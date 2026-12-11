<?php
declare(strict_types=1);

namespace App\Foundation\I18n;

/**
 * Catalogue translator with English fallback.
 *
 * `t('auth.sign_in')` returns the active locale's string, or the English
 * string, or the key itself when even English has no entry. `%s` placeholders
 * are fed with vsprintf; named `:name` placeholders are also supported.
 */
final class Translator
{
    /** @var array<string,array<string,string>> */
    private static array $catalogs = [];

    /** @param array<int|string,string|int|float> $args */
    public static function get(string $key, array $args = [], ?string $locale = null): string
    {
        $locale = $locale ?? Locale::current();
        $value = self::catalog($locale)[$key]
            ?? self::catalog('en')[$key]
            ?? $key;

        foreach ($args as $name => $arg) {
            if (is_string($name)) {
                $value = str_replace(':' . $name, (string) $arg, $value);
            }
        }
        if ($args !== [] && str_contains($value, '%')) {
            try {
                $value = vsprintf($value, array_values($args));
            } catch (\Throwable $e) {
                // A malformed catalogue string must not break a page.
            }
        }
        return $value;
    }

    /** @return array<string,string> Full catalogue for prefix lookups. */
    public static function entries(?string $locale = null): array
    {
        return self::catalog($locale ?? Locale::current());
    }

    /** @return array<string,string> */
    private static function catalog(string $locale): array
    {
        if (isset(self::$catalogs[$locale])) {
            return self::$catalogs[$locale];
        }
        $file = defined('BASE_PATH') ? BASE_PATH . '/lang/' . $locale . '.php' : '';
        $data = $file !== '' && is_file($file) ? require $file : [];
        return self::$catalogs[$locale] = is_array($data) ? $data : [];
    }
}
