<?php

declare(strict_types=1);

namespace Modules\Websites\Services;

use Modules\Core\Services\NginxIsolationService;
use Modules\Core\Services\WebServerService;

/**
 * Website-level custom directives for the non-nginx engines.
 *
 * Apache accepts a small allowlist of response/redirect directives; OLS
 * accepts rewriteCond/rewriteRule only (internal targets). Both are validated
 * here for immediate user feedback and again by the agent (`web_backend.rs`)
 * as defense in depth. Saving applies through the engine backend with a
 * rollback to the previous text when the backend refuses to start.
 */
class WebEngineCustomService
{
    public const MAX_BYTES = 8192;
    public const MAX_LINES = 100;

    /** Apache directives that are safe in a per-site vhost. */
    private const APACHE_ALLOW = [
        'header', 'expiresactive', 'expiresbytype', 'expiresdefault',
        'errordocument', 'redirect', 'redirectmatch', 'directoryindex',
        'adddefaultcharset', 'fileetag',
    ];

    public function validate(string $engine, string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (strlen($text) > self::MAX_BYTES) {
            throw new \RuntimeException('Custom directives exceed 8 KB.');
        }
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text) === 1) {
            throw new \RuntimeException('Custom directives contain control characters.');
        }
        $lines = explode("\n", $text);
        if (count($lines) > self::MAX_LINES) {
            throw new \RuntimeException('Custom directives exceed ' . self::MAX_LINES . ' lines.');
        }
        $out = [];
        foreach ($lines as $raw) {
            $line = trim($raw);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if ($engine === 'apache') {
                $this->validateApacheLine($line);
            } elseif ($engine === 'openlitespeed') {
                $this->validateOlsLine($line);
            } else {
                throw new \RuntimeException('Unknown engine for custom directives.');
            }
            $out[] = $line;
        }
        return implode("\n", $out);
    }

    /**
     * Persist and apply the directives. Rolls the column back and re-syncs the
     * previous backend when the engine refuses to start the new config.
     */
    public function save(int $websiteId, string $engine, string $text): void
    {
        if (!in_array($engine, ['apache', 'openlitespeed'], true)) {
            throw new \RuntimeException('Unknown engine for custom directives.');
        }
        $column = $engine === 'apache' ? 'custom_apache' : 'custom_openlitespeed';
        $clean = $this->validate($engine, $text);

        $db = app('db');
        $site = $db->selectOne('SELECT * FROM `websites` WHERE `id` = ?', [$websiteId]);
        if ($site === null) {
            throw new \RuntimeException('Website not found.');
        }
        $account = $db->selectOne('SELECT * FROM `accounts` WHERE `id` = ?', [(int) $site['account_id']]);
        if ($account === null) {
            throw new \RuntimeException('Website has no account.');
        }

        $old = $site[$column] ?? null;
        $db->update('websites', [
            $column => $clean !== '' ? $clean : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ], '`id` = ?', [$websiteId]);

        $svc = app(WebServerService::class);
        if ($svc->effectiveEngine($account) !== $engine) {
            // Stored for a later engine switch; nothing to apply now.
            return;
        }

        try {
            $sync = $svc->syncBackend($account);
            if (($sync['status'] ?? '') !== 'success') {
                throw new \RuntimeException((string) ($sync['output'] ?? 'backend did not start'));
            }
            $port = (new NginxIsolationService())->portFor((int) $account['id']);
            if ($port !== null) {
                (new NginxIsolationService())->rewriteVhosts($account, $port, false, false);
            }
        } catch (\Throwable $e) {
            $db->update('websites', [
                $column => $old,
                'updated_at' => date('Y-m-d H:i:s'),
            ], '`id` = ?', [$websiteId]);
            try {
                $svc->syncBackend($account);
            } catch (\Throwable $ignored) {
            }
            throw new \RuntimeException($e->getMessage());
        }
    }

    private function validateApacheLine(string $line): void
    {
        if (str_contains($line, '<') || str_contains($line, '>')) {
            throw new \RuntimeException('Apache directives cannot open blocks or change the vhost: ' . $line);
        }
        if (substr_count($line, '"') % 2 !== 0) {
            throw new \RuntimeException('Unbalanced quotes in Apache directive: ' . $line);
        }
        $tokens = str_getcsv($line, ' ', '"', '\\');
        $name = strtolower((string) ($tokens[0] ?? ''));
        if ($name === '' || !in_array($name, self::APACHE_ALLOW, true)) {
            throw new \RuntimeException('Apache directive not allowed: ' . $name);
        }
        $scheme = static function (string $value): bool {
            $v = strtolower(ltrim($value));
            return str_starts_with($v, 'http://') || str_starts_with($v, 'https://') || str_starts_with($v, '//');
        };
        switch ($name) {
            case 'header':
                $actionIndex = isset($tokens[1]) && in_array(strtolower((string) $tokens[1]), ['always', 'onsuccess'], true) ? 2 : 1;
                $action = strtolower((string) ($tokens[$actionIndex] ?? ''));
                $header = (string) ($tokens[$actionIndex + 1] ?? '');
                if (!in_array($action, ['set', 'append', 'merge', 'add', 'unset', 'echo', 'edit', 'note'], true)
                    || preg_match('/^[A-Za-z0-9_-]+$/', $header) !== 1
                ) {
                    throw new \RuntimeException('Malformed Header directive: ' . $line);
                }
                break;
            case 'expiresactive':
                if (!in_array(strtolower((string) ($tokens[1] ?? '')), ['on', 'off'], true)) {
                    throw new \RuntimeException('ExpiresActive must be on or off: ' . $line);
                }
                break;
            case 'expiresbytype':
            case 'expiresdefault':
                if (count($tokens) < 3) {
                    throw new \RuntimeException('Malformed ' . $name . ' directive: ' . $line);
                }
                break;
            case 'errordocument':
                $status = (int) ($tokens[1] ?? 0);
                $target = (string) ($tokens[2] ?? '');
                if ($status < 400 || $status > 599 || !str_starts_with($target, '/') || $scheme($target)) {
                    throw new \RuntimeException('ErrorDocument needs a 4xx/5xx status and a local path: ' . $line);
                }
                break;
            case 'redirect':
            case 'redirectmatch':
                $from = (string) ($tokens[1] ?? '');
                $target = (string) ($tokens[2] ?? '');
                if (preg_match('/^[0-9]{3}$/', $from) === 1) {
                    $target = (string) ($tokens[3] ?? '');
                }
                if ($from === '' || $target === '' || !str_starts_with($target, '/') || $scheme($target)) {
                    throw new \RuntimeException('Redirect needs a local target path: ' . $line);
                }
                break;
            case 'directoryindex':
                if (count($tokens) < 2) {
                    throw new \RuntimeException('DirectoryIndex needs at least one file: ' . $line);
                }
                break;
            case 'adddefaultcharset':
            case 'fileetag':
                if (count($tokens) < 2) {
                    throw new \RuntimeException('Malformed ' . $name . ' directive: ' . $line);
                }
                break;
        }
    }

    private function validateOlsLine(string $line): void
    {
        if (str_contains($line, '<') || str_contains($line, '>')) {
            throw new \RuntimeException('OpenLiteSpeed custom rules cannot open blocks: ' . $line);
        }
        $tokens = str_getcsv($line, ' ', '"', '\\');
        $name = strtolower((string) ($tokens[0] ?? ''));
        if ($name === 'rewritecond') {
            if (count($tokens) < 3) {
                throw new \RuntimeException('Malformed rewriteCond: ' . $line);
            }
            return;
        }
        if ($name !== 'rewriterule') {
            throw new \RuntimeException('Only rewriteCond/rewriteRule are allowed here: ' . $line);
        }
        if (count($tokens) < 3) {
            throw new \RuntimeException('Malformed rewriteRule: ' . $line);
        }
        $target = (string) $tokens[2];
        $flags = strtolower(implode(' ', array_slice($tokens, 3)));
        $value = strtolower($target);
        if (!str_starts_with($target, '/') && !str_starts_with($target, '-')) {
            throw new \RuntimeException('Rewrite targets must be local paths: ' . $line);
        }
        if (str_contains($value, 'http://') || str_contains($value, 'https://') || str_starts_with($value, '//')) {
            throw new \RuntimeException('Rewrite targets must be local paths: ' . $line);
        }
        if (preg_match('/(^|[\\[,])p([,\\]]|$)/', $flags) === 1 || str_contains($flags, 'proxy')) {
            throw new \RuntimeException('Proxy rewrites are not allowed: ' . $line);
        }
    }
}
