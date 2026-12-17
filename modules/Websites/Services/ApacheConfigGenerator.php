<?php

declare(strict_types=1);

namespace Modules\Websites\Services;

use Modules\Core\Services\PhpVersionsService;

/**
 * Renders the per-account Apache backend for Mode A (nginx edge + Apache
 * site engine). Apache runs on 127.0.0.1:<account port> as the account user
 * and executes PHP through the account's existing PHP-FPM master sockets.
 *
 * TLS, WAF, rate limiting, IP denies, maintenance, hotlink and app proxies are
 * edge-owned (nginx), so the backend only needs: static files, PHP via FCGI,
 * front-controller rewrites, per-directory PHP pins, directory privacy and a
 * sandboxed .htaccess (AllowOverride FileInfo only).
 */
class ApacheConfigGenerator
{
    /** Modules the agent's validator accepts. Keep in sync with web_backend.rs. */
    private const MODULES = [
        'mod_mpm_event.so', 'mod_authz_core.so', 'mod_authz_host.so', 'mod_authn_core.so',
        'mod_authn_file.so', 'mod_auth_basic.so', 'mod_access_compat.so', 'mod_mime.so',
        'mod_dir.so', 'mod_rewrite.so', 'mod_proxy.so', 'mod_proxy_fcgi.so', 'mod_alias.so',
        'mod_headers.so', 'mod_unixd.so', 'mod_env.so', 'mod_setenvif.so', 'mod_expires.so',
        'mod_deflate.so', 'mod_log_config.so', 'mod_logio.so',
    ];

    public function generate(array $account, int $port): string
    {
        $username = (string) $account['username'];
        $base = '/home/' . $username . '/web/apache';
        $lines = [];
        $lines[] = '# cwhpanel-backend apache ' . $username . ' ' . $port;
        $lines[] = 'ServerRoot "' . \App\Foundation\Platform\Platform::apacheServerRoot() . '"';
        $lines[] = 'Listen 127.0.0.1:' . $port;
        $lines[] = 'PidFile ' . $base . '/logs/httpd.pid';
        $lines[] = 'ErrorLog ' . $base . '/logs/error.log';
        $lines[] = 'CustomLog ' . $base . '/logs/access.log combined';
        $lines[] = 'LogLevel warn';
        $lines[] = 'TypesConfig /etc/mime.types';
        $lines[] = 'ServerName localhost';
        $lines[] = 'ServerTokens Prod';
        $lines[] = 'ServerSignature Off';
        $lines[] = 'TraceEnable Off';
        $lines[] = 'Timeout 60';
        $lines[] = 'KeepAlive On';
        $lines[] = 'MaxKeepAliveRequests 100';
        $lines[] = 'KeepAliveTimeout 5';
        $moduleDir = \App\Foundation\Platform\Platform::apacheModulesDir();
        foreach (self::MODULES as $module) {
            // Debian/Ubuntu compile some modules in statically (unixd,
            // log_config, logio) and ship no .so; loading them fails hard.
            if (!is_file($moduleDir . '/' . $module)) {
                continue;
            }
            $directive = preg_replace('/^mod_/', '', $module);
            $directive = preg_replace('/\.so$/', '_module', $directive);
            $lines[] = 'LoadModule ' . $directive . ' ' . $moduleDir . '/' . $module;
        }
        $lines[] = '';
        // One child process with a bounded thread pool: the backend shares the
        // account's cgroup task budget with its PHP-FPM masters, and the
        // distro defaults (3 x 25 threads) consume ~80 tasks per account.
        $lines[] = '<IfModule mpm_event_module>';
        $lines[] = '    StartServers 1';
        $lines[] = '    MinSpareThreads 4';
        $lines[] = '    MaxSpareThreads 8';
        $lines[] = '    ThreadsPerChild 8';
        $lines[] = '    MaxRequestWorkers 8';
        $lines[] = '    MaxConnectionsPerChild 0';
        $lines[] = '</IfModule>';

        foreach ($this->sites($account) as $site) {
            $lines[] = $this->vhost($site, $account, $port);
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Active websites for an account, deduped by label (most recently touched
     * wins, matching the nginx vhost writer), with the fields the renderer
     * needs.
     *
     * @return array<int,array<string,mixed>>
     */
    private function sites(array $account): array
    {
        $db = app('db');
        $rows = $db->select(
            'SELECT w.*, d.name AS domain_name FROM websites w
             LEFT JOIN domains d ON d.id = w.domain_id
             WHERE w.account_id = ? AND w.status = ? ORDER BY w.updated_at DESC, w.id DESC',
            [(int) $account['id'], 'active']
        );
        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $label = strtolower(trim((string) ($row['label'] ?? '')));
            if ($label === '' || isset($seen[$label])) {
                continue;
            }
            $seen[$label] = true;
            $out[] = $row;
        }
        return $out;
    }

    private function vhost(array $site, array $account, int $port): string
    {
        $username = (string) $account['username'];
        $name = strtolower((string) ($site['domain_name'] ?: $site['label']));
        $docroot = rtrim((string) ($site['document_root'] ?? ''), '/');
        if ($docroot === '') {
            return '';
        }
        // Framework apps installed at the domain root serve from their
        // webroot (Laravel public/, …) and may need extra front controllers,
        // static asset dirs, a query-arg router and sensitive-path denies —
        // the same features the nginx generator implements.
        $rawRoot = $docroot;
        $app = null;
        try {
            $app = (new NginxConfigGenerator())->rootAppForDocroot((int) ($account['id'] ?? 0), $docroot);
        } catch (\Throwable $e) {
            $app = null;
        }
        $appWebroot = (string) ($app['webroot'] ?? '');
        if ($appWebroot !== '') {
            $docroot .= '/' . $appWebroot;
        }
        $front = (string) ($app['front'] ?? 'index.php');
        if (preg_match('#^[A-Za-z0-9._-]+\.php$#', $front) !== 1) {
            $front = 'index.php';
        }
        $pageParam = (string) ($app['page_param'] ?? '');
        $appRoutes = (array) ($app['routes'] ?? []);
        $appStatics = (array) ($app['static'] ?? []);
        $appDenies = (array) ($app['deny_paths'] ?? []);

        $php = (string) ($site['php_version'] ?? '84');
        $socket = PhpVersionsService::socket($username, $php);
        $siteId = (int) ($site['id'] ?? 0);
        $htaccess = $this->htaccessEnabled($site);

        $out = [];
        $out[] = '<VirtualHost 127.0.0.1:' . $port . '>';
        $out[] = '    ServerName ' . $name;
        $out[] = '    ServerAlias www.' . $name;
        $out[] = '    DocumentRoot "' . $docroot . '"';
        $out[] = '';
        $out[] = '    <Directory "' . $docroot . '">';
        $out[] = '        Options -Indexes -FollowSymLinks +SymLinksIfOwnerMatch';
        $out[] = '        AllowOverride ' . ($htaccess ? 'FileInfo Options=Indexes' : 'None');
        $out[] = '        Require all granted';
        $out[] = '        DirectoryIndex index.php index.html index.htm';
        $out[] = '    </Directory>';
        $out[] = '';
        $out[] = '    <FilesMatch "^\\.(?!well-known)">';
        $out[] = '        Require all denied';
        $out[] = '    </FilesMatch>';
        $out[] = '    <FilesMatch "\\.php$">';
        $out[] = '        SetHandler "proxy:unix:' . $socket . '|fcgi://localhost"';
        $out[] = '    </FilesMatch>';
        // Route front controllers append PATH_INFO (/api/... => index.php/...).
        $out[] = '    AcceptPathInfo On';
        $out[] = '';

        // Static asset dirs beside the webroot (e.g. EspoCRM client/): served
        // from the install root, never executing PHP (the alias is outside the
        // webroot, so the DocumentRoot handler does not apply).
        foreach ($appStatics as $static) {
            $abs = $rawRoot . '/' . $static;
            $out[] = '    Alias /' . $static . '/ "' . $abs . '/"';
            $out[] = '    <Directory "' . $abs . '">';
            $out[] = '        Options -Indexes -FollowSymLinks +SymLinksIfOwnerMatch';
            $out[] = '        AllowOverride None';
            $out[] = '        Require all granted';
            $out[] = '    </Directory>';
        }

        $needsRewrite = $pageParam !== '' || $appRoutes !== [] || $appStatics !== [] || $appDenies !== [];
        if ($needsRewrite) {
            $out[] = '    RewriteEngine On';
            // Sensitive install paths (credential stores) never serve.
            foreach ($appDenies as $entry) {
                if (str_ends_with($entry, '/')) {
                    $pattern = '^/' . preg_quote(rtrim($entry, '/'), '#') . '/';
                } else {
                    $pattern = '^/' . preg_quote($entry, '#') . '$';
                }
                $out[] = '    RewriteRule ' . $pattern . ' - [F,L]';
            }
            // Static asset trees are files-only.
            foreach ($appStatics as $static) {
                $out[] = '    RewriteRule ^/' . preg_quote($static, '#') . '/.*\\.php$ - [R=404,L]';
            }
            // Extra front controllers under the webroot (EspoCRM api/portal).
            foreach ($appRoutes as $prefix => $frontFile) {
                $frontUri = '/' . ltrim((string) $frontFile, '/');
                $frontCond = '    RewriteCond %{REQUEST_URI} !^' . preg_quote($frontUri, '#') . '(?:/|$)';
                $out[] = $frontCond;
                $out[] = '    RewriteRule ^/' . preg_quote((string) $prefix, '#') . '$ ' . $frontUri . ' [L,QSA]';
                $out[] = $frontCond;
                $out[] = '    RewriteRule ^/' . preg_quote((string) $prefix, '#') . '/(.*)$ ' . $frontUri . '/$1 [L,QSA]';
            }
        }

        if ($pageParam !== '') {
            // Query-arg router (WonderCMS page=): pretty paths become
            // /<front>?<param>=<path> with the original query preserved.
            $out[] = '    RewriteCond %{REQUEST_FILENAME} !-f';
            $out[] = '    RewriteCond %{REQUEST_FILENAME} !-d';
            $out[] = '    RewriteRule ^/?(.*)$ /' . $front . '?' . $pageParam . '=$1 [L,QSA]';
        } else {
            // Existing files are served as-is; anything else goes to the front
            // controller (parity with nginx try_files /index.php?$query_string).
            // RewriteCond -f is unreliable in the proxied vhost context, so use
            // Apache's FallbackResource which has exactly these semantics.
            $out[] = '    FallbackResource /' . $front;
        }

        foreach ($this->phpDirBlocks($siteId, $docroot, $username) as $block) {
            $out[] = '';
            $out[] = $block;
        }

        // Website custom directives (allowlisted by WebEngineCustomService
        // and re-validated by the agent between these markers).
        $custom = trim((string) ($site['custom_apache'] ?? ''));
        if ($custom !== '') {
            $out[] = '    # cwhpanel-custom-begin';
            foreach (explode("\n", $custom) as $line) {
                $out[] = '    ' . $line;
            }
            $out[] = '    # cwhpanel-custom-end';
        }

        $out[] = '</VirtualHost>';
        $out[] = '';
        return implode("\n", $out);
    }

    private function htaccessEnabled(array $site): bool
    {
        if (array_key_exists('apache_htaccess', $site) && $site['apache_htaccess'] !== null) {
            return (bool) $site['apache_htaccess'];
        }
        try {
            $value = app('db')->scalar("SELECT `value` FROM `settings` WHERE `key` = 'webserver.apache_htaccess'");
            return $value === null ? true : (bool) (int) $value;
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Per-directory PHP pins render as nested <Directory> blocks with their
     * own FCGI handler (parity with the nginx per-dir locations).
     *
     * @return string[]
     */
    private function phpDirBlocks(int $websiteId, string $docroot, string $username): array
    {
        $rows = app('db')->select(
            'SELECT `dir`, `php_version` FROM `website_php_dirs` WHERE `website_id` = ? ORDER BY `dir`',
            [$websiteId]
        );
        $blocks = [];
        foreach ($rows as $row) {
            $version = (string) ($row['php_version'] ?? '');
            if ($version === '') {
                continue;
            }
            $dir = trim((string) ($row['dir'] ?? ''), '/');
            if ($dir === '' || !preg_match('#^[A-Za-z0-9._/-]+$#', $dir) || str_contains($dir, '..')) {
                continue;
            }
            $path = $docroot . '/' . $dir;
            $socket = PhpVersionsService::socket($username, $version);
            $blocks[] = '    <Directory "' . $path . '">' . "\n"
                . '        <FilesMatch "\\.php$">' . "\n"
                . '            SetHandler "proxy:unix:' . $socket . '|fcgi://localhost"' . "\n"
                . '        </FilesMatch>' . "\n"
                . '    </Directory>';
        }
        return $blocks;
    }

}
