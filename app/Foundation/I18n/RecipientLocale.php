<?php

declare(strict_types=1);

namespace App\Foundation\I18n;

/**
 * Resolve the locale of a mail recipient so system notifications go out in the
 * language that person uses in the panel. Best-effort: any lookup failure
 * falls back to the active request locale.
 */
final class RecipientLocale
{
    public static function forEmail(?string $email): string
    {
        $email = trim((string) $email);
        if ($email === '') {
            return Locale::current();
        }
        try {
            $locale = app('db')->scalar('SELECT `locale` FROM `users` WHERE `email` = ? LIMIT 1', [$email]);
            if (is_string($locale) && Locale::isSupported($locale)) {
                return $locale;
            }
        } catch (\Throwable $e) {
            // fall through
        }
        return Locale::current();
    }

    public static function forAccount(array $account): string
    {
        if (!empty($account['email'])) {
            return self::forEmail((string) $account['email']);
        }
        try {
            $locale = app('db')->scalar(
                'SELECT u.`locale` FROM `users` u JOIN `accounts` a ON a.`user_id` = u.`id` WHERE a.`id` = ? LIMIT 1',
                [(int) ($account['id'] ?? 0)]
            );
            if (is_string($locale) && Locale::isSupported($locale)) {
                return $locale;
            }
        } catch (\Throwable $e) {
            // fall through
        }
        return Locale::current();
    }

    /** Locale of the first admin account (system notifications). */
    public static function admin(): string
    {
        try {
            $locale = app('db')->scalar(
                'SELECT `locale` FROM `users` WHERE `role_id` IS NOT NULL ORDER BY `id` LIMIT 1'
            );
            if (is_string($locale) && Locale::isSupported($locale)) {
                return $locale;
            }
        } catch (\Throwable $e) {
            // fall through
        }
        return Locale::current();
    }
}
