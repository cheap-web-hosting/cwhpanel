<?php
declare(strict_types=1);

namespace App\Foundation\Platform;

/**
 * Distro/capability abstraction.
 *
 * The panel is Rocky/EL-shaped today, but every port (Rocky 10, Alma, Ubuntu)
 * needs the same questions answered in one place: which package manager,
 * firewall, security module, PHP layout and filesystem paths are in play.
 * This class is intentionally the only source for those decisions; callers
 * keep working unchanged on EL9.
 */
final class Platform
{
    private static ?array $info = null;

    /** @return array{id:string,name:string,version:string,pretty:string,family:string} */
    public static function info(): array
    {
        if (self::$info !== null) {
            return self::$info;
        }
        $raw = [];
        if (is_file('/etc/os-release')) {
            foreach (file('/etc/os-release', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if (preg_match('/^([A-Z_]+)=(.*)$/', $line, $m)) {
                    $raw[$m[1]] = trim($m[2], "\"'");
                }
            }
        }
        $id = strtolower((string) ($raw['ID'] ?? 'linux'));
        $like = strtolower((string) ($raw['ID_LIKE'] ?? ''));
        $family = 'unknown';
        if (in_array($id, ['rocky', 'rhel', 'almalinux', 'centos', 'fedora', 'ol'], true)
            || str_contains($like, 'rhel') || str_contains($like, 'fedora')) {
            $family = 'el';
        } elseif (in_array($id, ['debian', 'ubuntu', 'linuxmint', 'pop'], true)
            || str_contains($like, 'debian') || str_contains($like, 'ubuntu')) {
            $family = 'debian';
        }
        return self::$info = [
            'id' => $id,
            'name' => (string) ($raw['NAME'] ?? 'Linux'),
            'version' => (string) ($raw['VERSION_ID'] ?? ($raw['VERSION'] ?? 'unknown')),
            'pretty' => (string) ($raw['PRETTY_NAME'] ?? ($raw['NAME'] ?? 'Linux')),
            'family' => $family,
        ];
    }

    public static function family(): string
    {
        return self::info()['family'];
    }

    public static function isEl(): bool
    {
        return self::family() === 'el';
    }

    /** Package manager used for install/update operations. */
    public static function packageManager(): string
    {
        return match (self::family()) {
            'el' => 'dnf',
            'debian' => 'apt',
            default => 'unknown',
        };
    }

    public static function serviceManager(): string
    {
        return 'systemd';
    }

    /** Active security module (SELinux is the only one currently enforced). */
    public static function security(): string
    {
        if (is_dir('/sys/fs/selinux')) {
            return 'selinux';
        }
        if (is_dir('/sys/kernel/security/apparmor')) {
            return 'apparmor';
        }
        return 'none';
    }

    public static function firewall(): string
    {
        if (is_file('/usr/bin/firewall-cmd')) {
            return 'firewalld';
        }
        if (is_file('/usr/sbin/ufw') || is_file('/usr/bin/ufw')) {
            return 'ufw';
        }
        if (is_file('/usr/sbin/nft')) {
            return 'nftables';
        }
        return 'none';
    }

    public static function phpLayout(): string
    {
        return match (self::family()) {
            'el' => 'remi',
            'debian' => 'sury',
            default => 'distro',
        };
    }

    /**
     * Canonical filesystem paths. Callers must not hardcode these elsewhere.
     *
     * @return array<string,string>
     */
    public static function paths(): array
    {
        return [
            'php_fpm_dir' => '/etc/php-fpm.d',
            'php_fpm_runtime' => '/run/php-fpm',
            'php_ini' => '/etc/php.ini',
            'php_cli' => '/usr/bin/php',
            'php_fpm' => '/usr/sbin/php-fpm',
            'remi_root' => '/opt/remi',
            'remi_etc' => '/etc/opt/remi',
            'nginx_conf' => '/etc/nginx/conf.d',
            'postfix' => '/etc/postfix',
            'dovecot' => '/etc/dovecot',
            'pdns' => '/etc/pdns',
            'backups' => '/var/backups',
            'panel_ssl' => '/etc/cwhpanel/ssl',
            'account_home' => '/home',
        ];
    }

    /** Apache module directory for this distro family. */
    public static function apacheModulesDir(): string
    {
        return self::family() === 'debian' ? '/usr/lib/apache2/modules' : '/usr/lib64/httpd/modules';
    }

    public static function phpCli(string $id): string
    {
        return $id === '84'
            ? self::paths()['php_cli']
            : self::paths()['remi_root'] . '/php' . $id . '/root/usr/bin/php';
    }

    public static function phpFpmBinary(string $id): string
    {
        return $id === '84'
            ? self::paths()['php_fpm']
            : self::paths()['remi_root'] . '/php' . $id . '/root/usr/sbin/php-fpm';
    }

    public static function phpIni(string $id): string
    {
        return $id === '84'
            ? self::paths()['php_ini']
            : self::paths()['remi_etc'] . '/php' . $id . '/php.ini';
    }

    public static function phpFpmPoolDir(string $id): string
    {
        return $id === '84'
            ? self::paths()['php_fpm_dir']
            : self::paths()['remi_etc'] . '/php' . $id . '/php-fpm.d';
    }

    /** @return array<string,bool> */
    public static function capabilities(): array
    {
        return [
            'selinux' => self::security() === 'selinux',
            'apparmor' => self::security() === 'apparmor',
            'firewalld' => self::firewall() === 'firewalld',
            'quota_tools' => is_file('/usr/sbin/setquota') || is_file('/usr/bin/setquota'),
            'xfs' => is_file('/usr/sbin/xfs_quota'),
            'remi' => is_dir('/opt/remi') || self::phpLayout() === 'remi',
        ];
    }
}
