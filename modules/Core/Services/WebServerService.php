<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Modules\Websites\Services\ApacheConfigGenerator;

/**
 * Selectable site web-server engines (Mode A).
 *
 * nginx stays the public edge (TLS/ACME/WAF/rate limits/privacy/app proxies)
 * and each account's sites are served by the selected engine on a loopback
 * port as the account user. nginx is the default; Apache is available in both
 * editions; OpenLiteSpeed is supplied by a paid module.
 */
class WebServerService
{
    private static ?bool $olsInstalled = null;

    public const ENGINES = [
        'nginx' => ['label' => 'Nginx', 'paid' => false],
        'apache' => ['label' => 'Apache', 'paid' => false],
        'openlitespeed' => ['label' => 'OpenLiteSpeed', 'paid' => true],
    ];

    public function defaultEngine(): string
    {
        try {
            $value = app('db')->scalar("SELECT `value` FROM `settings` WHERE `key` = 'webserver.engine'");
        } catch (\Throwable $e) {
            $value = null;
        }
        $engine = is_string($value) ? strtolower(trim($value)) : 'nginx';
        if (!isset(self::ENGINES[$engine]) || !$this->available($engine)) {
            return 'nginx';
        }
        return $engine;
    }

    public function setDefaultEngine(string $engine): void
    {
        $engine = strtolower(trim($engine));
        if (!isset(self::ENGINES[$engine])) {
            throw new \InvalidArgumentException('Unknown web server engine.');
        }
        if (!$this->available($engine)) {
            throw new \RuntimeException(self::ENGINES[$engine]['label'] . ' is not installed on this server.');
        }
        app('db')->statement(
            "INSERT INTO `settings` (`key`, `value`, `updated_at`) VALUES ('webserver.engine', ?, NOW())
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `updated_at` = NOW()",
            [$engine]
        );
    }

    /** Effective engine for an account: explicit override, else the default. */
    public function effectiveEngine(array $account): string
    {
        $override = strtolower(trim((string) ($account['web_engine'] ?? '')));
        if ($override !== '' && isset(self::ENGINES[$override]) && $this->available($override)) {
            return $override;
        }
        return $this->defaultEngine();
    }

    public function available(string $engine): bool
    {
        return match ($engine) {
            'nginx' => is_file('/usr/sbin/nginx'),
            'apache' => is_file(\App\Foundation\Platform\Platform::apacheBinary()),
            // The binary lives outside the panel pool's open_basedir, so ask
            // the privileged agent instead of stat()ing it from PHP-FPM.
            'openlitespeed' => class_exists('Modules\\OpenLiteSpeed\\Module') && $this->openLiteSpeedInstalled(),
            default => false,
        };
    }

    private function openLiteSpeedInstalled(): bool
    {
        if (self::$olsInstalled !== null) {
            return self::$olsInstalled;
        }
        try {
            $result = app('provisioning')->execute('web.backend.available', ['engine' => 'openlitespeed']);
            return self::$olsInstalled = trim((string) ($result['output'] ?? '')) !== '';
        } catch (\Throwable $e) {
            return self::$olsInstalled = false;
        }
    }

    /** @return array<string,array{label:string,paid:bool,available:bool}> */
    public function engines(): array
    {
        $out = [];
        foreach (self::ENGINES as $id => $meta) {
            $out[$id] = $meta + ['available' => $this->available($id)];
        }
        return $out;
    }

    public function isPaid(string $engine): bool
    {
        return (bool) (self::ENGINES[$engine]['paid'] ?? false);
    }

    /**
     * Render and (re)start the account backend for its effective engine.
     * Returns ['status' => 'success'|'error', 'output' => string].
     */
    public function syncBackend(array $account): array
    {
        $engine = $this->effectiveEngine($account);
        if ($engine === 'nginx') {
            return ['status' => 'success', 'output' => 'nginx engine uses the edge directly.'];
        }
        // The nginx worker and the backend share the loopback port. A stale
        // worker (engine toggle/test drift) must die before the backend starts,
        // or the engine binds EADDRINUSE and crash-loops while sites 502.
        try {
            app('provisioning')->execute('nginx.worker.stop', ['account' => (string) $account['username']]);
        } catch (\Throwable $e) {
        }
        if ($engine === 'openlitespeed') {
            return $this->syncOpenLiteSpeed($account);
        }

        $port = (new NginxIsolationService())->portFor((int) $account['id']);
        if ($port === null) {
            return ['status' => 'error', 'output' => 'account id too large for a backend port.'];
        }

        try {
            $config = (new ApacheConfigGenerator())->generate($account, $port);
        } catch (\Throwable $e) {
            return ['status' => 'error', 'output' => 'config render failed: ' . $e->getMessage()];
        }

        $prov = app('provisioning');
        $steps = [
            'web.backend.tree' => ['account' => $account['username'], 'engine' => 'apache'],
            'web.backend.write' => ['account' => $account['username'], 'engine' => 'apache', 'port' => (string) $port, 'config' => $config],
            'web.backend.start' => $this->startArgs($account, 'apache'),
        ];
        foreach ($steps as $op => $args) {
            $result = $prov->execute($op, $args);
            if (($result['status'] ?? '') !== 'success') {
                return ['status' => 'error', 'output' => $op . ': ' . (string) ($result['output'] ?? 'failed')];
            }
        }

        // The unit start is asynchronous; poll briefly for an active backend.
        $active = false;
        for ($i = 0; $i < 6; $i++) {
            usleep(300000);
            $status = $prov->execute('web.backend.status', ['account' => $account['username']]);
            if (trim((string) ($status['output'] ?? '')) === 'active') {
                $active = true;
                break;
            }
        }
        if (!$active) {
            return ['status' => 'error', 'output' => 'backend did not start; see /home/'
                . $account['username'] . '/web/apache/logs/error.log'];
        }

        return ['status' => 'success', 'output' => 'apache backend active on 127.0.0.1:' . $port];
    }

    /**
     * Render and (re)start the per-account OpenLiteSpeed backend. The engine
     * module supplies the renderer; without it the paid engine is not
     * selectable (availability gate).
     *
     * @return array{status:string,output:string}
     */
    private function syncOpenLiteSpeed(array $account): array
    {
        if (!class_exists('Modules\\OpenLiteSpeed\\Services\\OpenLiteSpeedConfigGenerator')) {
            return ['status' => 'error', 'output' => 'OpenLiteSpeed requires the paid edition module.'];
        }
        $port = (new NginxIsolationService())->portFor((int) $account['id']);
        if ($port === null) {
            return ['status' => 'error', 'output' => 'account id too large for a backend port.'];
        }
        try {
            $rendered = (new \Modules\OpenLiteSpeed\Services\OpenLiteSpeedConfigGenerator())
                ->generate($account, $port);
        } catch (\Throwable $e) {
            return ['status' => 'error', 'output' => 'config render failed: ' . $e->getMessage()];
        }

        $prov = app('provisioning');
        $username = (string) $account['username'];
        $tree = $prov->execute('web.backend.tree', ['account' => $username, 'engine' => 'openlitespeed']);
        if (($tree['status'] ?? '') !== 'success') {
            return ['status' => 'error', 'output' => 'tree: ' . (string) ($tree['output'] ?? 'failed')];
        }

        $files = ['httpd_config.conf' => $rendered['server']];
        foreach ($rendered['vhosts'] as $name => $conf) {
            $files['vhconf/' . $name] = $conf;
        }
        foreach ($files as $file => $contents) {
            $result = $prov->execute('web.backend.write', [
                'account' => $username,
                'engine' => 'openlitespeed',
                'port' => (string) $port,
                'file' => $file,
                'config' => $contents,
            ]);
            if (($result['status'] ?? '') !== 'success') {
                return ['status' => 'error', 'output' => 'write ' . $file . ': ' . (string) ($result['output'] ?? 'failed')];
            }
        }

        $start = $prov->execute('web.backend.start', $this->startArgs($account, 'openlitespeed'));
        if (($start['status'] ?? '') !== 'success') {
            return ['status' => 'error', 'output' => 'start: ' . (string) ($start['output'] ?? 'failed')];
        }

        $active = false;
        for ($i = 0; $i < 8; $i++) {
            usleep(300000);
            $status = $prov->execute('web.backend.status', ['account' => $username]);
            if (trim((string) ($status['output'] ?? '')) === 'active') {
                $active = true;
                break;
            }
        }
        if (!$active) {
            return ['status' => 'error', 'output' => 'backend did not start; see /home/'
                . $username . '/web/openlitespeed/logs/error.log'];
        }

        return ['status' => 'success', 'output' => 'openlitespeed backend active on 127.0.0.1:' . $port];
    }

    /** @return array<string,string> */
    private function startArgs(array $account, string $engine): array
    {
        $cat = (int) ($account['mcs_category'] ?? 0);
        return [
            'account' => $account['username'],
            'engine' => $engine,
            'mcs_category' => ($cat > 0 && $cat <= 1023) ? 'c' . $cat : '',
        ];
    }

    public function status(array $account): string
    {
        $engine = $this->effectiveEngine($account);
        if ($engine === 'nginx') {
            return (new NginxIsolationService())->isEnabled($account)
                ? (new NginxIsolationService())->status($account)
                : 'edge';
        }
        if ($engine === 'apache' || $engine === 'openlitespeed') {
            $result = app('provisioning')->execute('web.backend.status', [
                'account' => $account['username'],
            ]);
            return trim((string) ($result['output'] ?? 'unknown'));
        }
        return 'unavailable';
    }

    /**
     * Switch one account to an engine (or back to the global default when
     * $engine is null). Persists the override, reroutes the edge, and rolls
     * back to the previous engine when the new backend cannot be started.
     *
     * @return array{status:string,output:string,engine:string}
     */
    public function switchAccount(array $account, ?string $engine, bool $override = true): array
    {
        $previous = $this->effectiveEngine($account);
        $target = $engine === null || $engine === '' ? $this->defaultEngine() : strtolower($engine);
        if (!isset(self::ENGINES[$target])) {
            return ['status' => 'error', 'output' => 'Unknown web server engine.', 'engine' => $previous];
        }
        if (!$this->available($target)) {
            return ['status' => 'error', 'output' => self::ENGINES[$target]['label'] . ' is not installed on this server.', 'engine' => $previous];
        }
        if ($this->isPaid($target) && !class_exists('Modules\\OpenLiteSpeed\\Module')) {
            return ['status' => 'error', 'output' => 'OpenLiteSpeed requires the paid edition module.', 'engine' => $previous];
        }

        $db = app('db');
        $id = (int) $account['id'];
        if ($target === 'openlitespeed') {
            $pins = (int) $db->scalar(
                'SELECT COUNT(*) FROM `website_php_dirs` d JOIN `websites` w ON w.`id` = d.`website_id` WHERE w.`account_id` = ?',
                [$id]
            );
            if ($pins > 0) {
                return [
                    'status' => 'error',
                    'output' => 'OpenLiteSpeed does not support per-directory PHP overrides; remove the pinned directories or use Apache/Nginx.',
                    'engine' => $previous,
                ];
            }
        }
        $oldEngine = $account['web_engine'] ?? null;
        $oldPort = $account['web_port'] ?? null;

        if ($target === $previous) {
            $healthy = $target === 'nginx'
                || (($account['web_port'] ?? null) !== null && $this->status($account) === 'active');
            if ($healthy) {
                return ['status' => 'success', 'output' => 'Already using ' . self::ENGINES[$target]['label'] . '.', 'engine' => $target];
            }
        }

        if ($target !== 'nginx') {
            $port = (new NginxIsolationService())->portFor($id);
            if ($port === null) {
                return ['status' => 'error', 'output' => 'account id too large for a backend port.', 'engine' => $previous];
            }
            $db->update('accounts', ['web_engine' => $override ? $target : null, 'web_port' => $port], '`id` = ?', [$id]);
            $account['web_engine'] = $override ? $target : null;
            $account['web_port'] = $port;

            // The backend reuses the account's loopback port; a running nginx
            // worker would keep it bound. Stop it first (the enabled flag is
            // kept so switching back re-provisions the worker).
            if (($oldPort ?? null) !== null || !empty($account['nginx_worker_enabled'])) {
                try {
                    app('provisioning')->execute('nginx.worker.stop', ['account' => $account['username']]);
                } catch (\Throwable $e) {
                    // Already stopped is fine; a live listener will surface in
                    // the backend start error below.
                }
            }

            try {
                $sync = $this->syncBackend($account);
                if ($sync['status'] === 'success') {
                    (new NginxIsolationService())->rewriteVhosts($account, $port, false, false);
                    $label = self::ENGINES[$target]['label'];
                    return ['status' => 'success', 'output' => 'Switched to ' . $label . ' (' . $sync['output'] . ').', 'engine' => $target];
                }
            } catch (\Throwable $e) {
                $sync = ['status' => 'error', 'output' => $e->getMessage()];
            }

            // Roll back.
            app('provisioning')->execute('web.backend.stop', ['account' => $account['username']]);
            $db->update('accounts', ['web_engine' => $oldEngine, 'web_port' => $oldPort], '`id` = ?', [$id]);
            $account['web_engine'] = $oldEngine;
            $account['web_port'] = $oldPort;
            $this->restoreEdge($account, $previous);
            return ['status' => 'error', 'output' => 'Switch failed: ' . $sync['output'], 'engine' => $previous];
        }

        // Back to nginx. An explicit choice persists as the 'nginx' override:
        // with a global default of Apache, clearing the override would keep
        // the account on Apache and the edge/backend state would disagree.
        if (($oldPort ?? null) !== null) {
            app('provisioning')->execute('web.backend.stop', ['account' => $account['username']]);
        }
        $db->update('accounts', ['web_engine' => $override ? 'nginx' : null, 'web_port' => null], '`id` = ?', [$id]);
        $account['web_engine'] = $override ? 'nginx' : null;
        $account['web_port'] = null;
        $this->restoreEdge($account, 'nginx');
        return ['status' => 'success', 'output' => 'Switched to Nginx.', 'engine' => 'nginx'];
    }

    /** Rebuild the account's edge vhosts for the given engine. */
    private function restoreEdge(array $account, string $engine): void
    {
        $iso = new NginxIsolationService();
        if ($engine === 'nginx') {
            if ($iso->isEnabled($account)) {
                $iso->enable($account);
            } else {
                $iso->restoreVhosts($account);
            }
            return;
        }
        // Re-start the previous backend as part of a rollback: an engine
        // switch stops the old unit first, so rewriting vhosts alone would
        // leave the site 502.
        try {
            $this->syncBackend($account);
        } catch (\Throwable $e) {
            app('logger')->warning('Backend restore after rollback failed: ' . $e->getMessage());
        }
        $port = (int) ($account['web_port'] ?? 0);
        if ($port > 0) {
            $iso->rewriteVhosts($account, $port, false, false);
        }
    }

    /**
     * Queue migration jobs for accounts that inherit the global default.
     * Explicit per-account overrides are skipped.
     *
     * @return int number of accounts queued
     */
    public function queueDefaultMigration(string $engine): int
    {
        $rows = app('db')->select(
            "SELECT * FROM `accounts` WHERE `status` = 'active' AND (`web_engine` IS NULL OR `web_engine` = '')"
        );
        $queued = 0;
        foreach ($rows as $account) {
            // The default is already switched, so effectiveEngine() reports the
            // new target for every inherited account. Decide from the actual
            // backend state instead: nginx = no web_port; apache = web_port set
            // AND the unit is active.
            $hasBackend = ($account['web_port'] ?? null) !== null;
            if ($engine === 'nginx') {
                if (!$hasBackend) {
                    continue;
                }
            } elseif ($hasBackend && $this->status($account) === 'active') {
                continue;
            }
            try {
                $payload = json_encode(['account_id' => (int) $account['id'], 'engine' => $engine]);
                $exists = app('db')->scalar(
                    "SELECT `id` FROM `jobs` WHERE `type` = 'web.engine.migrate'
                     AND `status` IN ('pending','running') AND `payload` LIKE ? LIMIT 1",
                    ['%"account_id":' . (int) $account['id'] . '%']
                );
                if ((int) $exists > 0) {
                    continue;
                }
                app('db')->insert('jobs', [
                    'type' => 'web.engine.migrate',
                    'status' => 'pending',
                    'payload' => $payload,
                    'result' => null,
                    'attempts' => 0,
                    'max_attempts' => 2,
                    'available_at' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $queued++;
            } catch (\Throwable $e) {
                app('logger')->warning('web-engine migration queue failed for ' . $account['username'] . ': ' . $e->getMessage());
            }
        }
        return $queued;
    }
}
