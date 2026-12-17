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

    /** Systemd PHP-FPM unit for a panel version id ("84" system included). */
    public static function phpFpmServiceFor(string $family, string $id): string
    {
        if ($family === 'debian') {
            return 'php' . self::phpDottedVersion($id) . '-fpm';
        }
        return $id === '84' ? 'php-fpm' : 'php' . $id . '-php-fpm';
    }

    public static function phpFpmService(string $id): string
    {
        return self::phpFpmServiceFor(self::family(), $id);
    }

    /** PowerDNS config directory (Debian/Ubuntu package uses /etc/powerdns). */
    public static function pdnsConfDir(): string
    {
        return self::family() === 'debian' ? '/etc/powerdns' : '/etc/pdns';
    }

    /** Debian/Ubuntu service names vs EL unit names. */
    public static function clamdServiceFor(string $family): string
    {
        return $family === 'debian' ? 'clamav-daemon' : 'clamd@scan';
    }

    public static function cronServiceFor(string $family): string
    {
        return $family === 'debian' ? 'cron' : 'crond';
    }

    public static function sshServiceFor(string $family): string
    {
        return $family === 'debian' ? 'ssh' : 'sshd';
    }

    public static function apacheServerRootFor(string $family): string
    {
        return $family === 'debian' ? '/etc/apache2' : '/etc/httpd';
    }

    public static function apacheServerRoot(): string
    {
        return self::apacheServerRootFor(self::family());
    }

    public static function apacheBinaryFor(string $family): string
    {
        return $family === 'debian' ? '/usr/sbin/apache2' : '/usr/sbin/httpd';
    }

    public static function apacheBinary(): string
    {
        return self::apacheBinaryFor(self::family());
    }

    /**
     * Units the Services page lists. Kept in tree-specific order/shape
     * (paid includes the spam stack; free omits it).
     * @return array<int,string>
     */
    public static function serviceUnitsFor(string $family): array
    {
        $spam = [];
        if ($family === 'debian') {
            return array_merge(
                ['nginx', 'php8.4-fpm', 'mariadb', 'pdns', 'postfix', 'dovecot'],
                $spam,
                ['vsftpd', self::clamdServiceFor($family), 'clamav-freshclam', self::cronServiceFor($family), 'ssh',
                 'cwhpanel-agent', 'cwhpanel-worker', 'cwhpanel-mail-policy']
            );
        }
        return array_merge(
            ['nginx', 'php-fpm', 'mariadb', 'pdns', 'postfix', 'dovecot'],
            $spam,
            ['vsftpd', self::clamdServiceFor($family), 'clamav-freshclam', self::cronServiceFor($family), 'sshd',
             'cwhpanel-agent', 'cwhpanel-worker', 'cwhpanel-mail-policy']
        );
    }

    /** @return array<int,string> */
    public static function serviceUnits(): array
    {
        return self::serviceUnitsFor(self::family());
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
        $debian = self::family() === 'debian';
        $sys = self::phpPathsFor(self::family(), '84');
        return [
            'php_fpm_dir' => $debian ? $sys['pool_dir'] : '/etc/php-fpm.d',
            'php_fpm_runtime' => '/run/php-fpm',
            'php_ini' => $debian ? $sys['ini'] : '/etc/php.ini',
            'php_cli' => $debian ? $sys['cli'] : '/usr/bin/php',
            'php_fpm' => $debian ? $sys['fpm'] : '/usr/sbin/php-fpm',
            'remi_root' => $debian ? '/usr' : '/opt/remi',
            'remi_etc' => $debian ? '/etc/php' : '/etc/opt/remi',
            'nginx_conf' => '/etc/nginx/conf.d',
            'postfix' => '/etc/postfix',
            'dovecot' => '/etc/dovecot',
            'pdns' => self::pdnsConfDir(),
            'backups' => '/var/backups',
            'panel_ssl' => '/etc/cwhpanel/ssl',
            'account_home' => '/home',
        ];
    }

    /** Local MariaDB/MySQL unix socket path (Debian /run/mysqld, EL /var/lib/mysql). */
    public static function mysqlSocket(): string
    {
        foreach (['/run/mysqld/mysqld.sock', '/var/lib/mysql/mysql.sock'] as $sock) {
            if (file_exists($sock)) {
                return $sock;
            }
        }
        return self::family() === 'debian' ? '/run/mysqld/mysqld.sock' : '/var/lib/mysql/mysql.sock';
    }

    /** Apache module directory for this distro family. */
    public static function apacheModulesDir(): string
    {
        return self::family() === 'debian' ? '/usr/lib/apache2/modules' : '/usr/lib64/httpd/modules';
    }

    /** Panel PHP id ("74".."86") -> dotted version ("7.4".."8.6"). */
    public static function phpDottedVersion(string $id): string
    {
        return (strlen($id) === 2 && ctype_digit($id)) ? $id[0] . '.' . $id[1] : $id;
    }

    /**
     * PHP binary/config paths for a distro family + panel version id. Pure
     * lookup so tests can assert the Debian/Sury layout on an EL host too.
     *
     * @return array{cli:string,fpm:string,ini:string,pool_dir:string}
     */
    public static function phpPathsFor(string $family, string $id): array
    {
        if ($family === 'debian') {
            $ver = self::phpDottedVersion($id);
            return [
                'cli' => '/usr/bin/php' . $ver,
                'fpm' => '/usr/sbin/php-fpm' . $ver,
                'ini' => '/etc/php/' . $ver . '/fpm/php.ini',
                'pool_dir' => '/etc/php/' . $ver . '/fpm/pool.d',
            ];
        }
        if ($id === '84') {
            return [
                'cli' => '/usr/bin/php',
                'fpm' => '/usr/sbin/php-fpm',
                'ini' => '/etc/php.ini',
                'pool_dir' => '/etc/php-fpm.d',
            ];
        }
        return [
            'cli' => '/opt/remi/php' . $id . '/root/usr/bin/php',
            'fpm' => '/opt/remi/php' . $id . '/root/usr/sbin/php-fpm',
            'ini' => '/etc/opt/remi/php' . $id . '/php.ini',
            'pool_dir' => '/etc/opt/remi/php' . $id . '/php-fpm.d',
        ];
    }

    public static function phpCli(string $id): string
    {
        return self::phpPathsFor(self::family(), $id)['cli'];
    }

    public static function phpFpmBinary(string $id): string
    {
        return self::phpPathsFor(self::family(), $id)['fpm'];
    }

    public static function phpIni(string $id): string
    {
        return self::phpPathsFor(self::family(), $id)['ini'];
    }

    public static function phpFpmPoolDir(string $id): string
    {
        return self::phpPathsFor(self::family(), $id)['pool_dir'];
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
