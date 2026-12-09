<?php
declare(strict_types=1);

namespace App\Foundation\I18n;

/**
 * Tiny locale resolver for the panel. No framework, no gettext.
 *
 * Resolution order:
 *   1. explicit session choice (language switcher)
 *   2. users.locale (persisted preference)
 *   3. APP_LOCALE (installer default)
 *   4. English
 */
final class Locale
{
    /** @var array<string,string> */
    public const SUPPORTED = [
        'en' => 'English',
        'fr' => 'Français',
        'ar' => 'العربية',
    ];

    private static ?string $current = null;

    public static function isSupported(string $locale): bool
    {
        return isset(self::SUPPORTED[$locale]);
    }

    public static function boot(): void
    {
        self::$current = self::resolve();
    }

    public static function current(): string
    {
        return self::$current ??= self::resolve();
    }

    public static function direction(?string $locale = null): string
    {
        return ($locale ?? self::current()) === 'ar' ? 'rtl' : 'ltr';
    }

    public static function label(string $locale): string
    {
        return self::SUPPORTED[$locale] ?? $locale;
    }

    /** Persist the choice for the session and (when signed in) the user. */
    public static function set(string $locale): bool
    {
        if (!self::isSupported($locale)) {
            return false;
        }
        self::$current = $locale;
        try {
            app('session')->put('locale', $locale);
        } catch (\Throwable $e) {
            // CLI/bootstrap: no session; the user row still persists it.
        }
        try {
            $id = app('auth')->id();
            if ($id !== null) {
                app('db')->update('users', [
                    'locale' => $locale,
                    'updated_at' => date('Y-m-d H:i:s'),
                ], '`id` = ?', [$id]);
            }
        } catch (\Throwable $e) {
            // Locale persistence must never break the request.
        }
        return true;
    }

    private static function resolve(): string
    {
        try {
            $choice = (string) (app('session')->get('locale') ?? '');
            if (self::isSupported($choice)) {
                return $choice;
            }
        } catch (\Throwable $e) {
        }
        try {
            $user = app('auth')->user();
            $saved = $user !== null ? (string) ($user->locale ?? '') : '';
            if (self::isSupported($saved)) {
                return $saved;
            }
        } catch (\Throwable $e) {
        }
        try {
            $env = strtolower(trim((string) env('APP_LOCALE', '')));
            if (self::isSupported($env)) {
                return $env;
            }
        } catch (\Throwable $e) {
        }
        return 'en';
    }
}
