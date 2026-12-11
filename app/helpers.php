<?php

declare(strict_types=1);

use App\Foundation\Application;

if (!function_exists('app')) {
    function app(?string $id = null)
    {
        $app = Application::instance();

        if ($id === null) {
            return $app;
        }

        return $app->container()->get($id);
    }
}

if (!function_exists('config')) {
    function config(?string $key = null, $default = null)
    {
        $config = app('config');

        if ($key === null) {
            return $config;
        }

        return $config->get($key, $default);
    }
}

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        return app('env')->get($key, $default);
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim(config('app.url', ''), '/');
        // Keep absolute URLs on the ACTIVE origin's port. Split-panel admin
        // pages are served on PANEL_ADMIN_PORT (e.g. 8443) while APP_URL
        // carries no port, so a bare APP_URL action would post to the public
        // vhost and round-trip through the area guard (a 302 there used to
        // drop POST bodies; now 307, but posting straight to the origin port
        // is strictly safer — same host, so the session cookie still applies).
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
        if ($port > 0 && $port !== $defaultPort && !isset($parts['port'])) {
            $host = $parts['host'] ?? '';
            if ($host !== '') {
                $base = $scheme . '://' . $host . ':' . $port;
            }
        }
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        // Root-relative on purpose: static assets carry no session, so they
        // must load identically on every host/scheme (server IP, hostname,
        // http/https). Absolute APP_URL assets caused unstyled pages + mixed
        // content when the panel was reached via the hostname. Route URLs
        // (url()) stay absolute to APP_URL — session stickiness depends on it.
        // The ?v= mtime busts CDN/browser caches on every deploy change.
        $url = '/assets/' . ltrim($path, '/');
        if (defined('BASE_PATH')) {
            $mtime = @filemtime(BASE_PATH . '/public' . $url);
            if ($mtime !== false) {
                $url .= '?v=' . $mtime;
            }
        }
        return $url;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path)
    {
        return \App\Foundation\Response::redirect($path);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $token = app('csrf')->token();
        return '<input type="hidden" name="_token" value="' . e($token) . '">';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return app('csrf')->token();
    }
}

if (!function_exists('old')) {
    function old(string $key, $default = '')
    {
        return app('session')->old($key, $default);
    }
}

if (!function_exists('session')) {
    function session()
    {
        return app('session');
    }
}

if (!function_exists('auth')) {
    function auth()
    {
        return app('auth');
    }
}

if (!function_exists('module_enabled')) {
    /**
     * True when a module is enabled in the DB AND its code is present.
     * Scripts/cron entry points use this to exit cleanly instead of fatalling
     * on a service class that a disabled/removed module no longer provides.
     */
    function module_enabled(string $module): bool
    {
        try {
            return app()->moduleManager()->isEnabled($module)
                && class_exists('Modules\\' . ucfirst($module) . '\\Module');
        } catch (\Throwable) {
            return false;
        }
    }
}

if (!function_exists('feature_enabled')) {
    function feature_enabled(string $feature): bool
    {
        // Fail open when the package-gating module is disabled or its code is
        // absent (free tree): hiding features because the gate itself is gone
        // would break cross-feature links for no policy reason.
        try {
            if (!app()->moduleManager()->isEnabled('packages')
                || !class_exists(\Modules\Packages\Services\FeatureService::class)
            ) {
                return true;
            }
        } catch (\Throwable) {
            return true;
        }

        return app(\Modules\Packages\Services\FeatureService::class)->enabledForUser(auth()->user(), $feature);
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = [], ?string $layout = null)
    {
        return app('view')->make($template, $data, $layout);
    }
}

if (!function_exists('icon')) {
    function icon(string $name, int $size = 18): string
    {
        return app('icons')->render($name, $size);
    }
}

if (!function_exists('audit')) {
    function audit(string $action, ?string $resourceType = null, $resourceId = null, array $metadata = []): void
    {
        app('audit')->log($action, $resourceType, $resourceId, $metadata);
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return BASE_PATH . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : '');
    }
}

if (!function_exists('event')) {
    function event(string $name, array $payload = []): \App\Foundation\Events\Event
    {
        return app('events')->dispatch($name, $payload);
    }
}

if (!function_exists('hash_password')) {
    /**
     * Hash a password with the strongest algorithm the runtime actually
     * supports. `defined('PASSWORD_ARGON2ID')` is NOT a reliable signal —
     * the constant exists even in PHP builds compiled without libargon2,
     * where `password_hash(PASSWORD_ARGON2ID)` throws and
     * `password_verify()` silently fails on argon2id hashes. Probe
     * `password_algos()` instead and fall back to bcrypt.
     */
    function hash_password(string $plain): string
    {
        if (in_array(PASSWORD_ARGON2ID, password_algos(), true)) {
            return password_hash($plain, PASSWORD_ARGON2ID, ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]);
        }

        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}

if (!function_exists('empty_state')) {
    /**
     * Standard table empty-state row. $html is rendered as-is (it may carry
     * action links), so escape any plain text at the call site.
     */
    function empty_state(int $colspan = 6, ?string $html = null): string
    {
        $html ??= t('common.nothing_here');
        return '<tr><td colspan="' . max(1, $colspan) . '" class="empty">' . $html . '</td></tr>';
    }
}

if (!function_exists('t')) {
    /** Translate a catalogue key in the active locale (English fallback). */
    function t(string $key, array $args = []): string
    {
        return \App\Foundation\I18n\Translator::get($key, $args);
    }
}

if (!function_exists('tx')) {
    /**
     * Translate a UI label by its English source text. Catalogue entries live
     * under the `ui.` namespace; a missing entry falls back to the source text
     * so untranslated labels still render.
     */
    function tx(string $text): string
    {
        $key = 'ui.' . $text;
        $translated = t($key);
        if ($translated !== $key) {
            return $translated;
        }
        // Dynamic flashes concatenate a translated prefix with runtime data
        // (an address, a count, a key). Translate the longest catalogue
        // prefix that ends on a boundary and keep the remainder verbatim.
        $best = '';
        $bestValue = null;
        foreach (\App\Foundation\I18n\Translator::entries() as $candidate => $value) {
            if (!str_starts_with($candidate, 'ui.')) {
                continue;
            }
            $source = substr($candidate, 3);
            if ($source === '' || !str_starts_with($text, $source) || strlen($source) <= strlen($best)) {
                continue;
            }
            $next = $text[strlen($source)] ?? '';
            if ($next !== '' && !preg_match('/[\s:.,;!?\-]/', $next)) {
                continue;
            }
            $best = $source;
            $bestValue = $value;
        }
        return $bestValue === null ? $text : $bestValue . substr($text, strlen($best));
    }
}

if (!function_exists('tl')) {
    /** Translate with an explicit locale (mail recipients, queued work). */
    function tl(string $key, array $args = [], ?string $locale = null): string
    {
        return \App\Foundation\I18n\Translator::get($key, $args, $locale);
    }
}

if (!function_exists('locale')) {
    function locale(): string
    {
        return \App\Foundation\I18n\Locale::current();
    }
}

if (!function_exists('locale_dir')) {
    function locale_dir(): string
    {
        return \App\Foundation\I18n\Locale::direction();
    }
}

if (!function_exists('locale_label')) {
    function locale_label(string $locale): string
    {
        return \App\Foundation\I18n\Locale::label($locale);
    }
}

if (!function_exists('nav_label')) {
    /** Translate a navigation item by id, falling back to its English label. */
    function nav_label(array $item): string
    {
        $id = (string) ($item['id'] ?? '');
        if ($id !== '') {
            $key = 'nav.' . $id;
            $translated = t($key);
            if ($translated !== $key) {
                return $translated;
            }
        }
        return (string) ($item['label'] ?? '');
    }
}

if (!function_exists('format_number')) {
    /** Locale-aware integer/decimal formatting (intl when available). */
    function format_number(int|float $value, int $decimals = 0): string
    {
        if (class_exists('NumberFormatter')) {
            try {
                $fmt = new \NumberFormatter(locale(), \NumberFormatter::DECIMAL);
                $fmt->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
                $fmt->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
                $out = $fmt->format($value);
                if (is_string($out)) { return $out; }
            } catch (\Throwable $e) {
            }
        }
        return number_format($value, $decimals);
    }
}

if (!function_exists('format_date')) {
    /** Locale-aware date formatting; $pattern is an ICU pattern. */
    function format_date(string $value, string $pattern = 'd MMM y'): string
    {
        if ($value === '') { return ''; }
        try {
            $ts = strtotime($value);
            if ($ts === false) { return $value; }
            if (class_exists('IntlDateFormatter')) {
                $fmt = new \IntlDateFormatter(locale(), \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, date_default_timezone_get(), \IntlDateFormatter::GREGORIAN, $pattern);
                $out = $fmt->format($ts);
                if (is_string($out)) { return $out; }
            }
            return date('Y-m-d', $ts);
        } catch (\Throwable $e) {
            return $value;
        }
    }
}
