#!/usr/bin/env bash
#
# cwhpanel Debian/Ubuntu (apt/Sury) turn-up playbook.
#
# Invoked automatically by scripts/turn-up.sh when /etc/os-release is
# Debian/Ubuntu. Same contract as the EL playbook:
#   ./scripts/turn-up.sh [--non-interactive] [--panel-domain=panel.example.com]
#
# First-pass port: nginx (edge, user nginx shim), Sury/ondrej PHP 8.4 FPM,
# MariaDB, PowerDNS gmysql, Postfix/Dovecot/ClamAV/vsftpd base, panel user +
# agent + worker, database schema/seed, panel vhost + admin port, ufw rules.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
NONINTERACTIVE=0
PANEL_DOMAIN=""
for arg in "$@"; do
    case "$arg" in
        --non-interactive) NONINTERACTIVE=1 ;;
        --panel-domain=*) PANEL_DOMAIN="${arg#*=}" ;;
        --help|-h) sed -n '2,14p' "$0"; exit 0 ;;
        *) echo "unknown argument: $arg" >&2; exit 2 ;;
    esac
done

log()  { printf '\n==> %s\n' "$*"; }
step() { printf '    - %s\n' "$*"; }
warn() { printf '    ! WARN: %s\n' "$*"; }
die()  { printf '\nERROR: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" = "0" ] || die "must run as root"
[ -r /etc/os-release ] || die "missing /etc/os-release"
# shellcheck disable=SC1091
. /etc/os-release

export DEBIAN_FRONTEND=noninteractive
APT="apt-get"
apt_install() { $APT install -y -qq "$@"; }

env_get() {
    local key="$1" default="${2:-}"
    local v
    v="$(grep -E "^${key}=" "$here/.env" 2>/dev/null | head -1 | cut -d= -f2- || true)"
    printf '%s' "${v:-$default}"
}
env_set() {
    local file="$1" key="$2" val="$3"
    [ -f "$file" ] || return 0
    if grep -qE "^${key}=" "$file"; then
        sed -i "s#^${key}=.*#${key}=${val}#" "$file"
    else
        printf '%s=%s\n' "$key" "$val" >> "$file"
    fi
}
env_set_both() {
    env_set "$here/.env" "$1" "$2"
    [ "$here" = "$LIVE_DIR" ] || env_set "$LIVE_DIR/.env" "$1" "$2"
}

DB_HOST=$(env_get DB_HOST 127.0.0.1)
DB_PORT=$(env_get DB_PORT 3306)
DB_DATABASE=$(env_get DB_DATABASE cwhpanel)
DB_USERNAME=$(env_get DB_USERNAME cwhpanel)
[ "$DB_USERNAME" = "root" ] && DB_USERNAME=cwhpanel
DB_PASSWORD=$(env_get DB_PASSWORD "$(head -c 24 /dev/urandom | base64 | tr -dc 'a-zA-Z0-9' | head -c 24)")
PDNS_DB="${PDNS_DB:-pdns}"
PDNS_USER="${PDNS_USER:-pdns}"
PDNS_PASSWORD="${PDNS_PASSWORD:-$(sed -n 's/^gmysql-password=//p' /etc/powerdns/pdns.conf 2>/dev/null | head -1 || true)}"
PDNS_PASSWORD="${PDNS_PASSWORD:-$(head -c 24 /dev/urandom | base64 | tr -dc 'a-zA-Z0-9' | head -c 24)}"

if [ ! -f "$here/.env" ]; then
    cp -a "$here/.env.example" "$here/.env"
    step "seeded .env from .env.example"
fi
for VAR in CWH_PANEL_ADMIN_KEY CWH_PANEL_CUSTOMER_KEY; do
    if ! grep -qE "^${VAR}=.+" "$here/.env"; then
        KEY_NEW="$(head -c 32 /dev/urandom | base64 | tr -d '=+/' | head -c 44)"
        echo "${VAR}=${KEY_NEW}" >> "$here/.env"
        step "generated ${VAR}"
    fi
done
for kv in "DB_HOST=$DB_HOST" "DB_PORT=$DB_PORT" "DB_DATABASE=$DB_DATABASE" \
          "DB_USERNAME=$DB_USERNAME" "DB_PASSWORD=$DB_PASSWORD"; do
    env_set "$here/.env" "${kv%%=*}" "${kv#*=}"
done
env_set "$here/.env" PROVISIONING_ENABLED true
env_set "$here/.env" APP_ENV production
env_set "$here/.env" APP_DEBUG false
if [ -d "$here/modules/SpamAssassin" ]; then
    env_set "$here/.env" APP_EDITION pro
else
    env_set "$here/.env" APP_EDITION free
fi

# Set the requested FQDN early so hostname -f / mail identity / TLS agree.
if [ -n "$PANEL_DOMAIN" ] && [[ "$PANEL_DOMAIN" == *.* ]] && [[ "$PANEL_DOMAIN" =~ [a-zA-Z] ]]; then
    hostnamectl set-hostname "$PANEL_DOMAIN" >/dev/null 2>&1 || true
    grep -qE "[[:space:]]${PANEL_DOMAIN}([[:space:]]|$)" /etc/hosts || printf '127.0.0.1 %s\n' "$PANEL_DOMAIN" >> /etc/hosts
fi

# ---------------------------------------------------------------------------
log "1/7 apt packages (Debian/Ubuntu)"
# The panel's Server > Updates owns automatic updates (apt via its own cron
# drop-in). Ubuntu's distro unattended-upgrades/apt-daily timers otherwise ran
# concurrently during regression sweeps, upgrading packages and restarting
# mariadb/postfix mid-test (bitten live on fresh 24.04).
systemctl disable --now unattended-upgrades.service apt-daily.timer apt-daily-upgrade.timer >/dev/null 2>&1 || true
systemctl stop apt-daily.service apt-daily-upgrade.service >/dev/null 2>&1 || true
systemctl mask unattended-upgrades.service apt-daily.timer apt-daily-upgrade.timer >/dev/null 2>&1 || true
# Enable Ubuntu universe + the Sury/ondrej PHP 8.4 repo BEFORE installing the
# base package set: minimal cloud images ship without universe, and packages
# like pdns-server/fail2ban live there (bitten live on the first Ubuntu run).
case "${ID:-}" in
    ubuntu)
        add-apt-repository -y universe >/dev/null 2>&1 || true
        add-apt-repository -y ppa:ondrej/php >/dev/null 2>&1 || warn "PPA add failed (continuing)"
        ;;
    debian)
        curl -fsSL https://packages.sury.org/php/apt.gpg -o /etc/apt/trusted.gpg.d/sury-php.gpg 2>/dev/null || true
        echo "deb https://packages.sury.org/php/ ${VERSION_CODENAME:-bookworm} main" > /etc/apt/sources.list.d/sury-php.list
        ;;
esac
apt-get update -y -qq || true
apt_install ca-certificates curl gnupg lsb-release apt-transport-https software-properties-common \
    rsync git unzip zip jq whois sudo build-essential pkg-config libssl-dev \
    nginx apache2 mariadb-server mariadb-client pdns-server pdns-backend-mysql \
    postfix dovecot-core dovecot-imapd dovecot-pop3d dovecot-lmtpd dovecot-mysql dovecot-sieve \
    clamav clamav-daemon clamav-freshclam vsftpd opendkim opendkim-tools fail2ban ufw \
    python3 python3-venv python3-pip python3-pymysql bind9-dnsutils quota xfsprogs acl \
    apparmor apparmor-utils || die "base package install failed (see apt output above)"
apt_install php8.4-fpm php8.4-cli php8.4-common php8.4-mysql php8.4-gd php8.4-mbstring \
    php8.4-xml php8.4-zip php8.4-opcache php8.4-intl php8.4-bcmath php8.4-enchant \
    php8.4-gmp php8.4-ldap php8.4-pgsql php8.4-snmp php8.4-soap php8.4-tidy php8.4-imap \
    php8.4-curl php8.4-apcu php8.4-memcached php8.4-imagick 2>/dev/null || \
    die "PHP 8.4 packages not available (check the Sury/ondrej repo)"
# PHP 8.5 (EL parity; catalog apps such as Shlink pin >= 8.5). Sury 8.5 builds
# OPcache in, so there is deliberately no php8.5-opcache package.
apt_install php8.5-fpm php8.5-cli php8.5-common php8.5-mysql php8.5-gd php8.5-mbstring \
    php8.5-xml php8.5-zip php8.5-intl php8.5-bcmath php8.5-enchant php8.5-gmp php8.5-ldap \
    php8.5-pgsql php8.5-snmp php8.5-soap php8.5-tidy php8.5-imap php8.5-curl php8.5-apcu \
    php8.5-memcached php8.5-imagick 2>/dev/null || warn "PHP 8.5 packages not available on this distro (install later via Server → PHP Versions)"
# PHP-FPM reloads (pool add/edit, package switch) default to no grace period
# on Debian: systemctl reload sends USR2 and active FastCGI requests get
# reset, 502ing the panel itself when the panel pool shares php8.4-fpm while
# an API/browser request is provisioning a pooled account. A 10s
# process_control_timeout lets in-flight requests finish during reload.
for _pf in /etc/php/*/fpm/php-fpm.conf; do
    [ -f "$_pf" ] || continue
    if grep -qE '^;process_control_timeout[[:space:]]*=' "$_pf"; then
        sed -i -E 's/^;process_control_timeout[[:space:]]*=.*/process_control_timeout = 300s/' "$_pf"
    elif grep -qE '^process_control_timeout[[:space:]]*=[[:space:]]*0[[:space:]]*$' "$_pf"; then
        sed -i -E 's/^process_control_timeout[[:space:]]*=[[:space:]]*0[[:space:]]*$/process_control_timeout = 300s/' "$_pf"
    elif ! grep -qE '^process_control_timeout[[:space:]]*=' "$_pf"; then
        sed -i -E '0,/^\[global\]/s//[global]\nprocess_control_timeout = 300s/' "$_pf"
    fi
done
# ext4 user quotas need quota_v2 from linux-modules-extra (minimal cloud
# images ship only linux-modules). Best-effort for the running kernel; if the
# image kernel is stale, install the newest available modules-extra so quotas
# activate after the reboot into that kernel.
if ! modinfo -k "$(uname -r)" quota_v2 >/dev/null 2>&1; then
    _qpkg="linux-modules-extra-$(uname -r)"
    if ! dpkg -s "$_qpkg" >/dev/null 2>&1; then
        apt-get install -y -qq "$_qpkg" >/dev/null 2>&1 \
            || apt-get install -y -qq "linux-modules-extra-$(ls /lib/modules | grep -E '^[0-9]' | sort -V | tail -1)" >/dev/null 2>&1 \
            || warn "linux-modules-extra unavailable (ext4 quotas need it after kernel update)"
    fi
fi
# Shared PHP-FPM AppArmor profile (panel + pooled pools). Load it before the
# panel pool starts and add drop-ins to every installed phpX.Y-fpm daemon.
if [ -f /sys/module/apparmor/parameters/enabled ] && [ "$(cat /sys/module/apparmor/parameters/enabled 2>/dev/null)" = "Y" ]; then
    if [ -f "$here/deploy/apparmor/cwh-php-shared" ]; then
        install -d -m 0755 /etc/apparmor.d
        install -m 0644 "$here/deploy/apparmor/cwh-php-shared" /etc/apparmor.d/cwh-php-shared
        if command -v apparmor_parser >/dev/null 2>&1; then
            apparmor_parser -r /etc/apparmor.d/cwh-php-shared || warn "cwh-php-shared AppArmor profile load failed"
        fi
        for _bin in /usr/sbin/php-fpm[0-9]*; do
            [ -x "$_bin" ] || continue
            _ver="${_bin##*php-fpm}"
            install -d -m 0755 "/etc/systemd/system/php${_ver}-fpm.service.d"
            printf '[Service]\nAppArmorProfile=cwh-php-shared\n' > "/etc/systemd/system/php${_ver}-fpm.service.d/cwhpanel-apparmor.conf"
        done
        systemctl daemon-reload >/dev/null 2>&1 || true
    fi
    if [ -f "$here/deploy/apparmor/cwhpanel-cron" ]; then
        install -m 0644 "$here/deploy/apparmor/cwhpanel-cron" /etc/apparmor.d/cwhpanel-cron
        if command -v apparmor_parser >/dev/null 2>&1; then
            apparmor_parser -r /etc/apparmor.d/cwhpanel-cron >/dev/null 2>&1 || warn "cwhpanel-cron profile load failed"
        fi
    fi
fi
if command -v update-alternatives >/dev/null 2>&1; then
    update-alternatives --install /usr/bin/php php /usr/bin/php8.4 84 >/dev/null 2>&1 || true
    update-alternatives --set php /usr/bin/php8.4 >/dev/null 2>&1 || true
fi
[ -x /usr/bin/php ] || ln -sf /usr/bin/php8.4 /usr/bin/php
# Paid-only spam stack; optional on apt.
if [ -d "$here/modules/SpamAssassin" ]; then
    # Ubuntu/Debian split the daemon into the `spamd` package; without it
    # there is no spamd.service and spamc cannot connect.
    # Shell hardening makes compilers root-only (/usr/bin/make 0700); sa-compile's
    # postinst runs make as debian-spamd and aborts apt. It is an optional
    # Recommends (uncompiled SpamAssassin rules work) — purge it, clear any
    # half-configured state, and install the stack without recommends.
    apt-get purge -y -qq sa-compile >/dev/null 2>&1 || true
    dpkg --configure -a >/dev/null 2>&1 || true
    apt-get install -y -qq --no-install-recommends spamassassin spamass-milter spamd 2>/dev/null || warn "spamassassin/spamass-milter not available via apt"
    systemctl daemon-reload >/dev/null 2>&1 || true
    # spamass-milter is a generated SysV unit: `enable --now` may only write
    # the rc links without starting it — enable then explicitly restart both.
    systemctl enable spamd spamass-milter >/dev/null 2>&1 || true
    systemctl restart spamd spamass-milter >/dev/null 2>&1 || warn "spamd/spamass-milter failed to start"
fi
# Optional packages that vary across Ubuntu/Debian releases.
apt_install python3.11 python3.12 2>/dev/null || true
apt_install clamav-milter 2>/dev/null || warn "clamav-milter package unavailable"
apt_install libnginx-mod-http-modsecurity modsecurity-crs 2>/dev/null || warn "ModSecurity nginx module unavailable (WAF stays off)"
# Paid OpenLiteSpeed engine: LiteSpeed's apt repo ships the same binary path the
# panel manages (/usr/local/lsws/bin/openlitespeed). Mask the distro lsws
# service so only per-account backends run.
if [ -d "$here/modules/OpenLiteSpeed" ]; then
    if [ ! -x /usr/local/lsws/bin/openlitespeed ]; then
        curl -fsSL --max-time 60 https://repo.litespeed.sh -o /tmp/lsrepo.sh 2>/dev/null || true
        [ -s /tmp/lsrepo.sh ] && bash /tmp/lsrepo.sh >/dev/null 2>&1 || true
        apt-get update -qq >/dev/null 2>&1 || true
        apt_install openlitespeed 2>/dev/null || warn "openlitespeed install failed"
        rm -f /tmp/lsrepo.sh
    fi
    if [ -x /usr/local/lsws/bin/openlitespeed ]; then
        systemctl stop lsws lsws-admin >/dev/null 2>&1 || true
        systemctl disable lsws lsws-admin >/dev/null 2>&1 || true
        systemctl mask lsws lsws-admin >/dev/null 2>&1 || true
        systemctl reset-failed lsws lsws-admin >/dev/null 2>&1 || true
        step "OpenLiteSpeed engine installed (distro lsws service masked)"
    fi
fi
# Apache is the optional per-account backend engine (binary + modules only;
# the panel writes per-account configs under /home/<acct>/web/apache). Stop
# and mask the distro service so it never fights nginx for port 80.
systemctl disable --now apache2 >/dev/null 2>&1 || true
systemctl mask apache2 >/dev/null 2>&1 || true
systemctl reset-failed apache2 >/dev/null 2>&1 || true
step "packages installed"

# WAF: Debian's ModSecurity nginx module + modsecurity-crs package paths.
if [ -f /etc/nginx/modsecurity.conf ] && [ -d /usr/share/modsecurity-crs/rules ]; then
    install -d -m 0755 /etc/modsecurity
    # modsecurity-crs ships crs-setup.conf as a conffile under
    # /etc/modsecurity/crs. If it is missing (e.g. a prior over-eager clean),
    # recover it from the package archive so nginx -t can include it.
    if [ ! -f /etc/modsecurity/crs/crs-setup.conf ]; then
        _crs_tmp="$(mktemp -d)"
        if ( cd "$_crs_tmp" && apt-get download -qq modsecurity-crs >/dev/null 2>&1 &&              dpkg-deb -x modsecurity-crs_*.deb "$_crs_tmp/x" >/dev/null 2>&1 &&              [ -f "$_crs_tmp/x/etc/modsecurity/crs/crs-setup.conf" ] ); then
            install -d -m 0755 /etc/modsecurity/crs
            install -m 0644 "$_crs_tmp/x/etc/modsecurity/crs/crs-setup.conf" /etc/modsecurity/crs/crs-setup.conf
        fi
        rm -rf "$_crs_tmp"
    fi
    cat > /etc/modsecurity/cwhpanel-crs.conf <<'EOF'
# cwhpanel: ModSecurity base settings + OWASP CRS loaded once at http level.
Include /etc/nginx/modsecurity.conf
SecAuditLog /var/log/nginx/modsec_audit
Include /etc/modsecurity/crs/crs-setup.conf
Include /usr/share/modsecurity-crs/rules/*.conf
EOF
    cp "$here/deploy/cwhpanel-modsecurity.conf" /etc/nginx/conf.d/cwhpanel-modsecurity.conf
    step "WAF (OWASP CRS) wired"
fi

# ---------------------------------------------------------------------------
# nginx uses the Debian package default user www-data; the panel's pool/vhost
# and agent expect the group/user name `nginx` everywhere, so create that
# identity and point nginx at it (zero code drift between editions/OSes).
getent group nginx >/dev/null 2>&1 || groupadd --system nginx
id -u nginx >/dev/null 2>&1 || useradd --system --gid nginx --home-dir /var/lib/nginx --shell /usr/sbin/nologin nginx
install -d -m 0755 /var/lib/nginx /var/log/nginx /run/php-fpm
if [ -f /etc/nginx/nginx.conf ]; then
    sed -i -E 's/^user[[:space:]]+[^;]+;/user nginx;/' /etc/nginx/nginx.conf
    grep -qE '^[[:space:]]*include[[:space:]]+/etc/nginx/conf\.d/\*\.conf' /etc/nginx/nginx.conf || \
        sed -i '/^http[[:space:]]*{/a\    include /etc/nginx/conf.d/*.conf;' /etc/nginx/nginx.conf
fi
rm -f /etc/nginx/sites-enabled/default

# ---------------------------------------------------------------------------
log "2/7 MariaDB"
systemctl enable --now mariadb >/dev/null 2>&1 || warn "mariadb failed to start"
install -d -m 0755 /etc/mysql/mariadb.conf.d
printf '[mysqld]\nbind-address=127.0.0.1\n' > /etc/mysql/mariadb.conf.d/60-cwhpanel-bind.cnf
systemctl restart mariadb >/dev/null 2>&1 || true

mysql_root() {
    if mysql -N -e 'SELECT 1' >/dev/null 2>&1; then
        mysql "$@"
    else
        mysql -uroot "$@"
    fi
}
mysql_root -e "CREATE DATABASE IF NOT EXISTS \`$DB_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql_root -e "CREATE USER IF NOT EXISTS '$DB_USERNAME'@'localhost' IDENTIFIED BY '$DB_PASSWORD';"
mysql_root -e "CREATE USER IF NOT EXISTS '$DB_USERNAME'@'127.0.0.1' IDENTIFIED BY '$DB_PASSWORD';"
mysql_root -e "ALTER USER '$DB_USERNAME'@'localhost' IDENTIFIED BY '$DB_PASSWORD';"
mysql_root -e "ALTER USER '$DB_USERNAME'@'127.0.0.1' IDENTIFIED BY '$DB_PASSWORD';"
mysql_root -e "GRANT ALL PRIVILEGES ON \`$DB_DATABASE\`.* TO '$DB_USERNAME'@'localhost';"
mysql_root -e "GRANT ALL PRIVILEGES ON \`$DB_DATABASE\`.* TO '$DB_USERNAME'@'127.0.0.1';"
mysql_root -e "GRANT ALL PRIVILEGES ON *.* TO '$DB_USERNAME'@'localhost' WITH GRANT OPTION;"
mysql_root -e "GRANT ALL PRIVILEGES ON *.* TO '$DB_USERNAME'@'127.0.0.1' WITH GRANT OPTION;"

SCHEMA=""
for cand in \
    /usr/share/doc/pdns-backend-mysql/schema/schema.mysql.sql \
    /usr/share/pdns-backend-mysql/schema/schema.mysql.sql \
    /usr/share/doc/pdns-server/schema.mysql.sql \
    /usr/share/doc/pdns-backend-mysql/schema.mysql.sql; do
    [ -f "$cand" ] && { SCHEMA="$cand"; break; }
done
[ -n "$SCHEMA" ] || SCHEMA="$(dpkg -L pdns-backend-mysql 2>/dev/null | grep -E 'schema\.mysql\.sql$' | head -1 || true)"
[ -n "$SCHEMA" ] && [ -f "$SCHEMA" ] || die "could not locate pdns schema.mysql.sql"
mysql_root -e "CREATE DATABASE IF NOT EXISTS \`$PDNS_DB\` CHARACTER SET utf8mb4;"
mysql_root -e "CREATE USER IF NOT EXISTS '$PDNS_USER'@'localhost' IDENTIFIED BY '$PDNS_PASSWORD';"
mysql_root -e "ALTER USER '$PDNS_USER'@'localhost' IDENTIFIED BY '$PDNS_PASSWORD';"
mysql_root -e "GRANT ALL PRIVILEGES ON \`$PDNS_DB\`.* TO '$PDNS_USER'@'localhost';"
if ! mysql_root -N -e "USE \`$PDNS_DB\`; SHOW TABLES" 2>/dev/null | grep -q .; then
    mysql_root "$PDNS_DB" < "$SCHEMA"
    step "pdns schema loaded"
fi
mysql_root -e "FLUSH PRIVILEGES;"

# ---------------------------------------------------------------------------
log "3/7 PowerDNS"
getent group pdns >/dev/null 2>&1 || groupadd --system pdns
install -d -m 0755 /etc/powerdns
SOA_HOST="$(hostname -f 2>/dev/null || hostname 2>/dev/null || echo localhost)"
cat > /etc/powerdns/pdns.conf <<EOF
launch=gmysql
gmysql-host=${DB_HOST}
gmysql-port=${DB_PORT}
gmysql-dbname=${PDNS_DB}
gmysql-user=${PDNS_USER}
gmysql-password=${PDNS_PASSWORD}
gmysql-dnssec=yes
local-address=127.0.0.1,::1
query-cache-ttl=0
negquery-cache-ttl=0
domain-metadata-cache-ttl=1
zone-cache-refresh-interval=60
default-soa-content=${DNS_NAMESERVER:-ns1.$SOA_HOST} hostmaster.$SOA_HOST 0 10800 3600 604800 3600
EOF
chown root:pdns /etc/powerdns/pdns.conf
chmod 640 /etc/powerdns/pdns.conf
systemctl enable pdns >/dev/null 2>&1 || true
systemctl restart pdns >/dev/null 2>&1 || warn "pdns failed to start (check /etc/powerdns/pdns.conf)"
step "pdns (gmysql) configured"

# ---------------------------------------------------------------------------
log "4/7 Mail/base daemons"
systemctl enable postfix dovecot clamav-freshclam vsftpd >/dev/null 2>&1 || true
systemctl start postfix dovecot clamav-freshclam vsftpd >/dev/null 2>&1 || true
# Postfix identity safe defaults before the panel's mail.setup writes the rest.
postconf -e "myhostname = ${SOA_HOST}" >/dev/null 2>&1 || true
postconf -e "mydestination = localhost" >/dev/null 2>&1 || true
# Debian Dovecot packages split config; ensure sieve/LMTP dirs exist for the
# panel's mail.setup drop-in.
install -d -m 0755 /etc/dovecot/conf.d /run/dovecot || true
# Install the repo helper wrappers/deploy files that install.sh also refresh.
install -m 0644 "$here/deploy/cwhpanel-modsec-logrotate" /etc/logrotate.d/cwhpanel-modsec 2>/dev/null || true
install -m 0644 "$here/deploy/cwhpanel-tmp.sh" /etc/profile.d/cwhpanel-tmp.sh 2>/dev/null || true
install -m 0755 -o root -g root "$here/deploy/cwhpanel-netns" /usr/local/sbin/cwhpanel-netns 2>/dev/null || true
/usr/local/sbin/cwhpanel-netns host-setup >/dev/null 2>&1 || true
install -m 0755 -o root -g root "$here/deploy/cwhpanel-sendmail" /usr/local/sbin/cwhpanel-sendmail 2>/dev/null || true
if [ -e /usr/sbin/sendmail ] && [ ! -L /usr/sbin/sendmail ] && [ ! -e /usr/sbin/sendmail.postfix ]; then
    mv /usr/sbin/sendmail /usr/sbin/sendmail.postfix
fi
ln -sf /usr/local/sbin/cwhpanel-sendmail /usr/sbin/sendmail 2>/dev/null || true

# Postfix hardening: no VRFY user enumeration.
postconf -e 'disable_vrfy_command = yes' >/dev/null 2>&1 || true

# OpenDKIM: install our config (Debian packages ship a default pointing at a
# non-existent key -> exit 78 and every message defers).
mkdir -p /etc/opendkim /etc/cwhpanel/dkim
if ! cmp -s "$here/deploy/opendkim.conf" /etc/opendkim.conf 2>/dev/null; then
    [ -f /etc/opendkim.conf ] && cp -a /etc/opendkim.conf "/etc/opendkim.conf.bak-$(date +%Y%m%d-%H%M%S)" || true
    install -m 0644 "$here/deploy/opendkim.conf" /etc/opendkim.conf
fi
: > /etc/opendkim/hosting-internal-hosts
for h in 127.0.0.1 ::1 localhost "$(hostname -f 2>/dev/null)"; do
    printf '%s\n' "$h" >> /etc/opendkim/hosting-internal-hosts
done
if [ -n "${PANEL_PUBLIC_IP:-}" ]; then
    printf '%s\n' "$PANEL_PUBLIC_IP" >> /etc/opendkim/hosting-internal-hosts
fi
: > /etc/opendkim/hosting-key.table
: > /etc/opendkim/hosting-signing.table
for k in /etc/cwhpanel/dkim/*.priv; do
    [ -f "$k" ] || continue
    dom="$(basename "$k" .priv)"
    case "$dom" in
        *.*) printf 'default._domainkey.%s %s:default:%s\n' "$dom" "$dom" "$k" >> /etc/opendkim/hosting-key.table
             printf '*@%s default._domainkey.%s\n' "$dom" "$dom" >> /etc/opendkim/hosting-signing.table ;;
    esac
done
chown root:opendkim /etc/opendkim/hosting-key.table /etc/opendkim/hosting-signing.table /etc/opendkim/hosting-internal-hosts 2>/dev/null || true
chmod 0640 /etc/opendkim/hosting-key.table /etc/opendkim/hosting-signing.table 2>/dev/null || true
# Debian/Ubuntu ship /etc/default/opendkim with SOCKET=local:$RUNDIR/
# opendkim.sock; the init wrapper passes that via `-p`, overriding the Socket
# line in /etc/opendkim.conf. Point it at the loopback TCP port the panel's
# milter chain and Postfix expect, then restart (the package postinst already
# started opendkim with the distro config, so `enable --now` alone is a no-op).
if [ -f /etc/default/opendkim ]; then
    if grep -q '^SOCKET=' /etc/default/opendkim; then
        sed -i -E 's|^SOCKET=.*|SOCKET=inet:8891@localhost|' /etc/default/opendkim
    else
        printf '\nSOCKET=inet:8891@localhost\n' >> /etc/default/opendkim
    fi
fi
systemctl enable opendkim >/dev/null 2>&1 || true
systemctl restart opendkim >/dev/null 2>&1 || warn "opendkim failed to start"

# ClamAV mail milter (loopback TCP 8893; Debian config + SysV init unit).
cat > /etc/cwhpanel/clamav-milter.conf <<'EOF'
# Managed by cwhpanel — do not edit.
MilterSocket inet:8893@localhost
ClamdSocket unix:/run/clamav/clamd.ctl
User clamav
PidFile /run/clamav/clamav-milter.pid
Foreground false
OnInfected Reject
AddHeader Replace
LogSyslog yes
LogInfected Basic
EOF
cp /etc/cwhpanel/clamav-milter.conf /etc/clamav/clamav-milter.conf
systemctl restart clamav-milter >/dev/null 2>&1 || warn "clamav-milter failed to start"
# Wait for ClamAV signature DBs before starting clamd (empty DB = exit).
systemctl enable --now clamav-freshclam >/dev/null 2>&1 || true
db_ready() {
    { [ -f /var/lib/clamav/main.cvd ] || [ -f /var/lib/clamav/main.cld ]; } \
        && { [ -f /var/lib/clamav/daily.cvd ] || [ -f /var/lib/clamav/daily.cld ]; }
}
if ! db_ready; then
    step "waiting for clamav databases (freshclam, up to ~10 min)..."
    # The package/init service can be left "active (exited)" from an earlier
    # start (boot/postinst) without a running updater; restart it once so a
    # real download loop starts.
    systemctl restart clamav-freshclam >/dev/null 2>&1 || true
    for i in $(seq 1 60); do
        sleep 10
        if db_ready; then break; fi
    done
fi
if ! db_ready; then
    # Fallback: run one foreground update (freshclam daemon unavailable/raced).
    timeout 180 freshclam --stdout >/dev/null 2>&1 || true
fi
if db_ready; then
    systemctl enable --now clamav-daemon >/dev/null 2>&1 || warn "clamav-daemon failed to start"
else
    warn "no clamav databases yet (freshclam still downloading; start clamav-daemon later)"
fi

# Wire postfix milters in order: spamass (if active), ClamAV, OpenDKIM last.
milter_parts=""
systemctl is-active --quiet spamass-milter && milter_parts="$milter_parts unix:spamass/spamass.sock"
systemctl is-active --quiet clamav-milter && milter_parts="$milter_parts inet:localhost:8893"
systemctl is-active --quiet opendkim && milter_parts="$milter_parts inet:localhost:8891"
milter_parts="$(printf '%s' "$milter_parts" | sed 's/^ *//')"
postconf -e "smtpd_milters = $milter_parts"
postconf -e "non_smtpd_milters = $milter_parts"
if [ -n "$milter_parts" ]; then
    postconf -e 'milter_default_action = tempfail'
else
    postconf -e 'milter_default_action = accept'
fi
systemctl reload postfix >/dev/null 2>&1 || true

# Shell hardening: hidepid=2 hides other tenancies' processes; compilers are
# root-only (friction against local exploit builds, cleared by some package
# updates — turn-up/pentest re-assert it).
if ! grep -qE "^\s*proc\s+/proc\s" /etc/fstab 2>/dev/null; then
    printf 'proc /proc proc defaults,hidepid=2 0 0\n' >> /etc/fstab
fi
mount -o remount,hidepid=2 /proc 2>/dev/null || warn "hidepid remount failed"
for tool in /usr/bin/gcc /usr/bin/make /usr/bin/as /usr/bin/ld; do
    [ -e "$tool" ] && chmod 700 "$tool" 2>/dev/null || true
done
# Sysctl hardening drop-in (shared with EL; supported keys apply on Debian).
cp "$here/deploy/cwhpanel-sysctl.conf" /etc/sysctl.d/99-cwhpanel.conf 2>/dev/null || true
sysctl --system >/dev/null 2>&1 || true
step "shell hardening applied (hidepid + compiler perms + sysctl)"

# ---------------------------------------------------------------------------
log "5/7 Panel user + live tree"
ensure_panel_user() {
    if ! getent group cwhpanel-panel >/dev/null 2>&1; then
        groupadd --system cwhpanel-panel 2>/dev/null || groupadd --system cwhpanel-panel
    fi
    if ! getent passwd cwhpanel-panel >/dev/null 2>&1; then
        useradd --system --gid cwhpanel-panel --no-create-home --home-dir "$1" --shell /usr/sbin/nologin cwhpanel-panel 2>/dev/null || \
        useradd --system --gid cwhpanel-panel --shell /usr/sbin/nologin cwhpanel-panel
    fi
}
LIVE_DIR="${LIVE_DIR:-/opt/cwhpanel}"
ensure_panel_user "$LIVE_DIR"
mkdir -p "$LIVE_DIR"
if [ "$here" != "$LIVE_DIR" ]; then
    rsync -a --exclude 'agent/target' --exclude 'storage/*' --exclude '.env' --exclude '.git' \
        "$here/" "$LIVE_DIR/" || die "rsync to $LIVE_DIR failed"
fi
if [ "$here" != "$LIVE_DIR" ]; then
    if [ -f "$LIVE_DIR/.env" ]; then
        for _pv in ADMIN_PASSWORD CUSTOMER_PASSWORD; do
            _lv="$(grep -E "^${_pv}=" "$LIVE_DIR/.env" 2>/dev/null | head -1 | cut -d= -f2- || true)"
            if [ -n "$_lv" ] && ! grep -qE "^${_pv}=.+" "$here/.env"; then
                env_set "$here/.env" "$_pv" "$_lv"
            fi
        done
    fi
    cp -a "$here/.env" "$LIVE_DIR/.env"
fi
chmod 600 "$here/.env"
chown root:cwhpanel-panel "$LIVE_DIR/.env" 2>/dev/null || true
chmod 640 "$LIVE_DIR/.env" 2>/dev/null || true
mkdir -p "$LIVE_DIR/storage/logs"
# ---------------------------------------------------------------------------
# Disk quotas (ext4/xfs): package disk_quota_mb must be enforced by the
# filesystem, not display-only. Root needs usrquota at mount time: persist via
# /etc/fstab + rootflags=usrquota, activate live when the kernel has quota_v2
# (ext4), else install a boot-time init unit for the next reboot.
# ---------------------------------------------------------------------------
_ROOT_FS="$(findmnt -no FSTYPE / 2>/dev/null || true)"
if [ "$_ROOT_FS" = "ext4" ] || [ "$_ROOT_FS" = "xfs" ]; then
    if [ -f /etc/fstab ] && ! awk '$2=="/" && $4 ~ /(^|,)usrquota(,|$)/ {f=1} END{exit !f}' /etc/fstab; then
        cp -a /etc/fstab /root/fstab.pre-cwhpanel-quota 2>/dev/null || true
        awk 'BEGIN{OFS=" "} $2=="/" && $4 !~ /(^|,)usrquota(,|$)/ {$4=$4",usrquota"} {print}' /etc/fstab > /etc/fstab.cwhnew \
            && mv /etc/fstab.cwhnew /etc/fstab
        findmnt --verify >/dev/null 2>&1 || warn "fstab verify failed after usrquota patch (backup /root/fstab.pre-cwhpanel-quota)"
    fi
    if ! grep -q 'rootflags=[^"]*usrquota' /etc/default/grub 2>/dev/null \
       && [ ! -f /etc/default/grub.d/99-cwhpanel-quota.cfg ]; then
        cp -a /etc/default/grub /root/grub.pre-cwhpanel-quota 2>/dev/null || true
        if [ -d /etc/default/grub.d ]; then
            # Ubuntu cloud images override GRUB_CMDLINE_LINUX_DEFAULT from
            # /etc/default/grub.d/50-cloudimg-settings.cfg; a 99- file runs last.
            cat > /etc/default/grub.d/99-cwhpanel-quota.cfg <<'GRUBQ'
GRUB_CMDLINE_LINUX_DEFAULT="${GRUB_CMDLINE_LINUX_DEFAULT:-} rootflags=usrquota"
GRUBQ
        elif [ -f /etc/default/grub ]; then
            if grep -q '^GRUB_CMDLINE_LINUX_DEFAULT=' /etc/default/grub; then
                sed -i -E 's/^(GRUB_CMDLINE_LINUX_DEFAULT=")([^"]*)"/\1\2 rootflags=usrquota"/' /etc/default/grub
            else
                printf 'GRUB_CMDLINE_LINUX_DEFAULT="quiet splash rootflags=usrquota"\n' >> /etc/default/grub
            fi
        fi
        if command -v update-grub >/dev/null 2>&1; then
            update-grub >/dev/null 2>&1 || warn "update-grub failed after rootflags=usrquota"
        fi
    fi

    _quota_active=0
    if findmnt -no OPTIONS / | grep -qE '(^|,)usrquota(,|$)'; then
        _quota_active=1
    elif [ "$_ROOT_FS" = "ext4" ] && modinfo -k "$(uname -r)" quota_v2 >/dev/null 2>&1; then
        if mount -o remount,usrquota / >/dev/null 2>&1; then
            [ -f /aquota.user ] || quotacheck -cum / >/dev/null 2>&1 || true
            quotaon / >/dev/null 2>&1 || true
            if findmnt -no OPTIONS / | grep -qE '(^|,)usrquota(,|$)'; then
                _quota_active=1
            fi
        fi
    fi
    if [ "$_quota_active" = "1" ]; then
        step "disk quotas active on / ($_ROOT_FS usrquota)"
    else
        if [ "$_ROOT_FS" = "ext4" ] && command -v quotacheck >/dev/null 2>&1; then
            cat > /etc/systemd/system/cwhpanel-quota-init.service <<'UNIT'
[Unit]
Description=cwhpanel ext4 user quota initialization
After=local-fs.target systemd-remount-fs.service
Before=cwhpanel-agent.service cwhpanel-worker.service php8.4-fpm.service nginx.service
[Service]
Type=oneshot
ExecStart=/bin/sh -c 'findmnt -no OPTIONS / | grep -q usrquota || exit 0; [ -f /aquota.user ] || quotacheck -cum / >/dev/null 2>&1 || true; quotaon / >/dev/null 2>&1 || true'
RemainAfterExit=yes
[Install]
WantedBy=multi-user.target
UNIT
            systemctl daemon-reload >/dev/null 2>&1 || true
            systemctl enable cwhpanel-quota-init.service >/dev/null 2>&1 || true
        fi
        warn "disk quotas NOT active yet on / ($_ROOT_FS) — install linux-modules-extra for the booted kernel and reboot (fstab/rootflags patched)"
    fi
fi
chown -R cwhpanel-panel:cwhpanel-panel "$LIVE_DIR/storage" 2>/dev/null || true
chown root:cwhpanel-panel "$LIVE_DIR/.env" "$LIVE_DIR/storage" 2>/dev/null || true

# Panel PHP-FPM pool (Sury 8.4 daemon).
install -d -m 0755 /etc/php/8.4/fpm/pool.d /var/log/php-fpm /run/php-fpm
cp "$here/deploy/php-fpm-panel.conf.example" /etc/php/8.4/fpm/pool.d/panel.conf
sed -i "s#^php_admin_value\\[open_basedir\\].*#php_admin_value[open_basedir] = /opt/cwhpanel:/usr/share/php:/var/lib/php:/var/lib/php/sessions:/usr/share/roundcubemail:/usr/share/roundcube:/var/lib/roundcube:/usr/share/phpMyAdmin:/var/backups:/tmp:/run:/etc/pki/tls:/etc/ssl/certs:/var/tmp:/etc:/usr/lib:/usr/bin:/usr/sbin:/sbin:/proc#" /etc/php/8.4/fpm/pool.d/panel.conf
touch /var/log/php-fpm/panel.log
chown cwhpanel-panel:cwhpanel-panel /var/log/php-fpm/panel.log 2>/dev/null || true
chmod 1733 /var/lib/php/sessions 2>/dev/null || true
# php8.4/8.5-fpm Debian units use /run/php by default; panel sockets live in
# /run/php-fpm and masters need the socket dir preserved across restarts.
for _pv in 8.4 8.5; do
    [ -x "/usr/sbin/php-fpm${_pv}" ] || continue
    install -d -m 0755 "/etc/systemd/system/php${_pv}-fpm.service.d"
    printf '[Service]\nRuntimeDirectory=php php-fpm\nRuntimeDirectoryPreserve=yes\nRestart=on-failure\nRestartSec=2\n' \
        > "/etc/systemd/system/php${_pv}-fpm.service.d/cwhpanel-sockets.conf"
    systemctl enable "php${_pv}-fpm" >/dev/null 2>&1 || true
done
systemctl daemon-reload
# Restart every installed Sury daemon so the AppArmor + socket drop-ins apply
# immediately on a fresh install (php8.5-fpm started during apt install).
for _bin in /usr/sbin/php-fpm[0-9]*; do
    [ -x "$_bin" ] || continue
    _pv="${_bin##*php-fpm}"
    systemctl restart "php${_pv}-fpm" >/dev/null 2>&1 || warn "php${_pv}-fpm failed to start"
done
step "panel php-fpm pool installed (Sury 8.4)"

# ---------------------------------------------------------------------------
log "6/7 Panel services (agent + worker + mail-policy)"
( cd "$LIVE_DIR" && bash ./install.sh --prod ) || die "install.sh failed"
# AppArmor profile for the Postfix policy daemon (root, untrusted SMTP input).
if [ -f /sys/module/apparmor/parameters/enabled ] && [ "$(cat /sys/module/apparmor/parameters/enabled 2>/dev/null)" = "Y" ]    && [ -f "$LIVE_DIR/deploy/apparmor/cwhpanel-mail-policy" ]; then
    install -m 0644 "$LIVE_DIR/deploy/apparmor/cwhpanel-mail-policy" /etc/apparmor.d/cwhpanel-mail-policy
    apparmor_parser -r /etc/apparmor.d/cwhpanel-mail-policy >/dev/null 2>&1 || warn "cwhpanel-mail-policy profile load failed"
    install -d -m 0755 /etc/systemd/system/cwhpanel-mail-policy.service.d
    printf '[Service]\nAppArmorProfile=cwhpanel-mail-policy\n' > /etc/systemd/system/cwhpanel-mail-policy.service.d/cwhpanel-apparmor.conf
    if [ -f "$LIVE_DIR/deploy/apparmor/cwhpanel-worker" ]; then
        install -m 0644 "$LIVE_DIR/deploy/apparmor/cwhpanel-worker" /etc/apparmor.d/cwhpanel-worker
        apparmor_parser -r /etc/apparmor.d/cwhpanel-worker >/dev/null 2>&1 || warn "cwhpanel-worker profile load failed"
        install -d -m 0755 /etc/systemd/system/cwhpanel-worker.service.d
        printf '[Service]\nAppArmorProfile=cwhpanel-worker\n' > /etc/systemd/system/cwhpanel-worker.service.d/cwhpanel-apparmor.conf
    fi
    if [ -f "$LIVE_DIR/deploy/apparmor/cwhpanel-agent" ]; then
        install -m 0644 "$LIVE_DIR/deploy/apparmor/cwhpanel-agent" /etc/apparmor.d/cwhpanel-agent
        apparmor_parser -r /etc/apparmor.d/cwhpanel-agent >/dev/null 2>&1 || warn "cwhpanel-agent profile load failed"
        install -d -m 0755 /etc/systemd/system/cwhpanel-agent.service.d
        printf '[Service]\nAppArmorProfile=cwhpanel-agent\n' > /etc/systemd/system/cwhpanel-agent.service.d/cwhpanel-apparmor.conf
        chmod 640 /etc/systemd/system/cwhpanel-agent.service.d/cwhpanel-apparmor.conf 2>/dev/null || true
    fi
    for _svc in cwhpanel-watchdog cwhpanel-boot-restore; do
        if [ -f "$LIVE_DIR/deploy/apparmor/$_svc" ]; then
            install -m 0644 "$LIVE_DIR/deploy/apparmor/$_svc" "/etc/apparmor.d/$_svc"
            apparmor_parser -r "/etc/apparmor.d/$_svc" >/dev/null 2>&1 || warn "$_svc profile load failed"
            install -d -m 0755 "/etc/systemd/system/${_svc}.service.d"
            printf '[Service]\nAppArmorProfile=%s\n' "$_svc" > "/etc/systemd/system/${_svc}.service.d/cwhpanel-apparmor.conf"
        fi
    done
    systemctl daemon-reload >/dev/null 2>&1 || true
fi
systemctl restart cwhpanel-agent.service >/dev/null 2>&1 || true
systemctl restart cwhpanel-worker.service >/dev/null 2>&1 || true
systemctl restart cwhpanel-mail-policy.service >/dev/null 2>&1 || true
# Hide PHP version; backups root:cwhpanel-panel 0750.
for ini in /etc/php/8.4/fpm/php.ini /etc/php/8.4/cli/php.ini; do
    [ -f "$ini" ] && sed -i -E 's/^;?expose_php[[:space:]]*=.*/expose_php = Off/' "$ini" || true
done
install -d -m 0750 -o root -g cwhpanel-panel /var/backups
# Panel update staging + app-installer download staging: root panel group
# writable (panel fetches signed releases; worker starts app downloads).
install -d -m 0770 -o root -g cwhpanel-panel /var/lib/cwhpanel /var/lib/cwhpanel/appinstaller
install -d -m 0750 -o root -g cwhpanel-panel /var/lib/cwhpanel/updates
systemctl try-restart php8.4-fpm >/dev/null 2>&1 || true

# ---------------------------------------------------------------------------
log "7/7 Database schema + seed"
for kv in "DB_HOST=$DB_HOST" "DB_PORT=$DB_PORT" "DB_DATABASE=$DB_DATABASE" \
          "DB_USERNAME=$DB_USERNAME" "DB_PASSWORD=$DB_PASSWORD"; do
    env_set_both "${kv%%=*}" "${kv#*=}"
done
if ! grep -qE '^MAIL_MASTER_PASSWORD=..+' "$here/.env"; then
    env_set_both MAIL_MASTER_PASSWORD "$(head -c 32 /dev/urandom | base64 | tr -d '=+/' | head -c 40)"
    step "generated MAIL_MASTER_PASSWORD"
fi
if ! grep -qE '^APP_KEY=.{16,}' "$here/.env"; then
    env_set_both APP_KEY "$(head -c 32 /dev/urandom | base64 | tr -d '=+/' | head -c 44)"
    step "generated APP_KEY"
fi
if ! grep -qE '^PANEL_PUBLIC_IP=[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+' "$here/.env"; then
    DETECTED_IP="$(curl -fsS --max-time 8 https://api.ipify.org 2>/dev/null | tr -d ' \t\r\n' || true)"
    if ! [[ "$DETECTED_IP" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        DETECTED_IP="$(ip route get 1.1.1.1 2>/dev/null | grep -oP 'src \K[0-9.]+' || true)"
    fi
    if [[ "$DETECTED_IP" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
        env_set_both PANEL_PUBLIC_IP "$DETECTED_IP"
        step "detected public IP: $DETECTED_IP"
    fi
fi
if ! grep -qE '^APP_URL=https?://[^/]+' "$here/.env" || grep -qE '^APP_URL=http://127\.0\.0\.1' "$here/.env"; then
    DETECTED_IP="$(env_get PANEL_PUBLIC_IP "")"
    if [ -n "$DETECTED_IP" ]; then
        env_set_both APP_URL "http://${DETECTED_IP}/"
    fi
fi
chmod 640 "$LIVE_DIR/.env"
chown root:cwhpanel-panel "$LIVE_DIR/.env" 2>/dev/null || true
( cd "$LIVE_DIR" && php scripts/install.php )
chown -R cwhpanel-panel:cwhpanel-panel "$LIVE_DIR/storage" 2>/dev/null || true
step "schema migrated + seeded"
if [ -S /run/cwhpanel/agent.sock ] && [ -f "$LIVE_DIR/scripts/install-app-runtimes.php" ]; then
    ( cd "$LIVE_DIR" && php scripts/install-app-runtimes.php ) 2>&1 | while IFS= read -r l; do step "$l"; done \
        || warn "some app runtimes could not be installed (Admin -> Runtimes retries)"
fi

# ---------------------------------------------------------------------------
log "7a/7 Panel web front"
PANEL_HOST="$PANEL_DOMAIN"
if [ -z "$PANEL_HOST" ]; then
    HN="$(hostname -f 2>/dev/null || hostname 2>/dev/null || echo '')"
    if [[ "$HN" =~ ^[A-Za-z0-9]([A-Za-z0-9.-]*\.)+[A-Za-z]{2,}$ ]] && [[ "$HN" != *.local ]] && [[ "$HN" != *.internal ]]; then
        PANEL_HOST="$HN"
    elif [ -n "${DETECTED_IP:-}" ]; then
        PANEL_HOST="$DETECTED_IP"
    else
        PANEL_HOST="_"
    fi
fi
if [ "$PANEL_HOST" != "_" ] && [[ "$PANEL_HOST" =~ [a-zA-Z] ]]; then
    _cururl="$(env_get APP_URL "")"
    if [ -z "$_cururl" ] || [[ "$_cururl" == http://127.* ]] || [[ -n "${DETECTED_IP:-}" && "$_cururl" == "http://${DETECTED_IP}/" ]]; then
        env_set_both APP_URL "http://${PANEL_HOST}/"
    fi
fi
if [[ "$PANEL_HOST" == *.* && "$PANEL_HOST" =~ [a-zA-Z] ]]; then
    cur1="$(env_get DNS_NAMESERVER "")"
    [ -z "$cur1" ] || [ "$cur1" = "ns1.example.com" ] && env_set_both DNS_NAMESERVER "ns1.${PANEL_HOST}"
    cur2="$(env_get DNS_NAMESERVER2 "")"
    [ -z "$cur2" ] && env_set_both DNS_NAMESERVER2 "ns2.${PANEL_HOST}"
    fi
PANEL_SERVER_NAMES="$PANEL_HOST"
DETECTED_IP="$(env_get PANEL_PUBLIC_IP "")"
if [[ "$PANEL_HOST" == *.* && "$PANEL_HOST" =~ [a-zA-Z] ]] && [ -n "$DETECTED_IP" ] && [ "$PANEL_HOST" != "$DETECTED_IP" ]; then
    PANEL_SERVER_NAMES="$PANEL_HOST $DETECTED_IP"
fi
if [ ! -f /etc/nginx/conf.d/panel.conf ] || grep -q '/path/to/cwhpanel' /etc/nginx/conf.d/panel.conf; then
    sed -e "s#root /path/to/cwhpanel/public;#root ${LIVE_DIR}/public;#" \
        -e "s#server_name _;#server_name ${PANEL_SERVER_NAMES};#" \
        -e "s#\${PANEL_HOST}#${PANEL_HOST}#g" \
        "$here/deploy/nginx-panel.conf.example" > /etc/nginx/conf.d/panel.conf
fi
rm -f /etc/nginx/sites-enabled/default
if nginx -t >/dev/null 2>&1; then
    systemctl enable --now nginx >/dev/null 2>&1 || true
    # restart (not reload): the nginx user shim must take effect for workers
    systemctl restart nginx >/dev/null 2>&1 || true
    step "nginx serving the panel on port 80"
else
    nginx -t 2>&1 | tail -5 || true
    warn "nginx -t failed; fix /etc/nginx/conf.d/panel.conf then reload nginx"
fi

# Admin port (default 8443): plain HTTP until a hostname TLS cert exists.
ADMIN_PORT_V="$(env_get PANEL_ADMIN_PORT 8443)"
env_set_both PANEL_ADMIN_PORT "$ADMIN_PORT_V"
[ "$here" = "$LIVE_DIR" ] || env_set "$LIVE_DIR/.env" PANEL_ADMIN_PORT "$ADMIN_PORT_V"
if [ -f /etc/nginx/conf.d/panel.conf ] && [ "$ADMIN_PORT_V" != "80" ] && [ "$ADMIN_PORT_V" != "443" ]; then
    if ! grep -qE "listen ${ADMIN_PORT_V}( ssl)?;" /etc/nginx/conf.d/panel.conf; then
        if grep -q "listen 443 ssl" /etc/nginx/conf.d/panel.conf && [ -s /etc/cwhpanel/ssl/hostname/fullchain.pem ]; then
            sed -i "0,/listen 443 ssl/s//listen ${ADMIN_PORT_V} ssl;\n    listen [::]:${ADMIN_PORT_V} ssl;\n    listen 443 ssl/" /etc/nginx/conf.d/panel.conf
        else
            sed -i "0,/listen \[::\]:80;/s//listen [::]:80;\n    listen ${ADMIN_PORT_V};\n    listen [::]:${ADMIN_PORT_V};/" /etc/nginx/conf.d/panel.conf
        fi
        nginx -t >/dev/null 2>&1 && systemctl reload-or-restart nginx >/dev/null 2>&1 || true
    fi
    step "admin panel port ${ADMIN_PORT_V} added to nginx vhost"
fi

# Panel DB least-privilege procedures + seed credential rotation.
( cd "$LIVE_DIR" && php scripts/install-db-admin-procedures.php ) >/dev/null 2>&1 || warn "panel DB scoping skipped"
( cd "$LIVE_DIR" && php scripts/rotate-default-credentials.php ) >/dev/null 2>&1 || warn "credential rotation skipped"
chown -R cwhpanel-panel:cwhpanel-panel "$LIVE_DIR/storage" 2>/dev/null || true

# ufw firewall: allow SSH first (never lock out), then web/mail/dns/ftp/admin.
SSH_PORT="$(sshd -T 2>/dev/null | awk '/^port /{print $2; exit}' || true)"
SSH_PORT="${SSH_PORT:-22}"
ufw --force reset >/dev/null 2>&1 || true
# app-netns forwarding: our nft chain at priority -10 enforces isolation;
# ufw's forward policy must ACCEPT so allowed cwh<->outside traffic passes.
if [ -f /etc/default/ufw ]; then
    sed -i 's/^DEFAULT_FORWARD_POLICY=.*/DEFAULT_FORWARD_POLICY="ACCEPT"/' /etc/default/ufw
fi
ufw default deny incoming >/dev/null 2>&1 || true
ufw default allow outgoing >/dev/null 2>&1 || true
ufw allow "${SSH_PORT}/tcp" >/dev/null 2>&1 || true
for p in 80/tcp 443/tcp "${ADMIN_PORT_V}/tcp" 25/tcp 465/tcp 587/tcp 110/tcp 143/tcp 993/tcp 995/tcp 53/tcp 53/udp 21/tcp 30000:30100/tcp; do
    ufw allow "$p" >/dev/null 2>&1 || true
done
ufw --force enable >/dev/null 2>&1 || warn "ufw enable failed"
step "ufw enabled (SSH + web/mail/DNS/FTP/admin ports)"

# 7c/7d: phpMyAdmin + Roundcube (need MariaDB + live tree + panel pool).
if [ -x "$LIVE_DIR/scripts/install-phpmyadmin.sh" ]; then
    ( cd "$LIVE_DIR" && bash scripts/install-phpmyadmin.sh ) || warn "phpMyAdmin install failed (continuing)"
    step "phpMyAdmin installed at /usr/share/phpMyAdmin"
fi
if [ -x "$LIVE_DIR/scripts/install-roundcube.sh" ]; then
    ( cd "$LIVE_DIR" && PANEL_ENV="$LIVE_DIR/.env" bash scripts/install-roundcube.sh ) || warn "Roundcube install failed (continuing)"
    step "Roundcube installed at /usr/share/roundcubemail"
fi
if [ -f /usr/share/roundcubemail/config/config.inc.php ]; then
    chown root:cwhpanel-panel /usr/share/roundcubemail/config/config.inc.php 2>/dev/null || true
    chmod 640 /usr/share/roundcubemail/config/config.inc.php 2>/dev/null || true
fi
if [ -f /usr/share/phpMyAdmin/config.inc.php ]; then
    chown root:cwhpanel-panel /usr/share/phpMyAdmin/config.inc.php 2>/dev/null || true
    chmod 640 /usr/share/phpMyAdmin/config.inc.php 2>/dev/null || true
fi
if [ -d /var/lib/roundcube ]; then
    chown -R cwhpanel-panel:cwhpanel-panel /var/lib/roundcube 2>/dev/null || true
fi

# Agent allowlist sanity (install.sh derived from the panel pool file).
OVERRIDE="/etc/systemd/system/cwhpanel-agent.service.d/override.conf"
if [ -f "$OVERRIDE" ] && ! grep -q "CWH_AGENT_ALLOWED_UIDS=0,.*$(id -u cwhpanel-panel)" "$OVERRIDE"; then
    warn "agent allowlist missing cwhpanel-panel uid; re-run install.sh --prod"
fi

# Best-effort mail/agent convergence (also re-applied by module actions).
if [ -S /run/cwhpanel/agent.sock ]; then
    MAIL_MP_V="$(env_get MAIL_MASTER_PASSWORD "")"
    ( cd "$LIVE_DIR" && MAIL_MP_V="$MAIL_MP_V" php -r 'require "scripts/_bootstrap.php"; $a=new App\Foundation\Application(BASE_PATH); $a->bootstrap(); try { app("provisioning")->execute("mail.setup", ["master_password" => (string) getenv("MAIL_MP_V")]); echo "mail.setup ok\n"; } catch (Throwable $e) { echo "mail.setup: ".$e->getMessage()."\n"; }' ) || true
    ( cd "$LIVE_DIR" && php -r 'require "scripts/_bootstrap.php"; $a=new App\Foundation\Application(BASE_PATH); $a->bootstrap(); try { app("provisioning")->execute("mail.smtp.setup", []); echo "mail.smtp.setup ok\n"; } catch (Throwable $e) { echo "mail.smtp.setup: ".$e->getMessage()."\n"; }' ) || true
    ( cd "$LIVE_DIR" && php -r 'require "scripts/_bootstrap.php"; $a=new App\Foundation\Application(BASE_PATH); $a->bootstrap(); try { app("provisioning")->execute("mail.milters.sync", []); echo "mail.milters.sync ok\n"; } catch (Throwable $e) { echo "mail.milters.sync: ".$e->getMessage()."\n"; }' ) || true
    ( cd "$LIVE_DIR" && php scripts/hostname-dns.php ) >/dev/null 2>&1 && step "hostname DNS seeded" || warn "hostname DNS not seeded (re-run scripts/hostname-dns.php)"
fi

# Hostname TLS is best-effort: DNS may not point here yet; re-run later.
if [ -f "$LIVE_DIR/scripts/provision-hostname-tls.php" ]; then
    _tls_args=()
    if [[ "$PANEL_HOST" == *.* && "$PANEL_HOST" =~ [a-zA-Z] ]]; then
        _tls_args=(--hostname="$PANEL_HOST")
    fi
    ( cd "$LIVE_DIR" && php scripts/provision-hostname-tls.php "${_tls_args[@]}" ) >/dev/null 2>&1 \
        && step "hostname TLS provisioned" || warn "hostname TLS not provisioned (re-run scripts/provision-hostname-tls.php later)"
fi

# Panel-scheduled cron drop-ins (log retention, DB quotas, threat sweep,
# update check, panel manager) — same set the EL playbook installs.
for _c in logprune dbquota threat panelcheck panelmanager; do
    if [ -f "$here/deploy/cwhpanel-${_c}.cron" ]; then
        sed "s#__PANEL_DIR__#${LIVE_DIR}#g" "$here/deploy/cwhpanel-${_c}.cron" > "/etc/cron.d/cwhpanel-${_c}"
        chmod 644 "/etc/cron.d/cwhpanel-${_c}"
    fi
done

# Whole-stack best-effort for DNSSEC safer defaults; watchdog timer optional.
if [ -f "$here/deploy/cwhpanel-watchdog.timer" ]; then
    cp "$here/deploy/cwhpanel-watchdog.service" "$here/deploy/cwhpanel-watchdog.timer" /etc/systemd/system/ 2>/dev/null || true
    systemctl daemon-reload
    systemctl enable --now cwhpanel-watchdog.timer >/dev/null 2>&1 || true
fi
# Restart drop-in for the scheduler itself so cron revives between sweeps.
install -d -m 0755 /etc/systemd/system/cron.service.d
printf '[Service]\nRestart=on-failure\nRestartSec=5\n' > /etc/systemd/system/cron.service.d/cwhpanel-watchdog.conf
systemctl daemon-reload
# Brute-force protection: fail2ban jails for SSH (stricter, in jail.local)
# plus Dovecot IMAP/POP3, Postfix SASL and vsftpd FTP (drop-in).
if [ -f "$here/deploy/cwhpanel-fail2ban.conf" ]; then
    install -d -m 0755 /etc/fail2ban/jail.d /etc/fail2ban/filter.d
    cp "$here/deploy/cwhpanel-fail2ban.conf" /etc/fail2ban/jail.d/cwhpanel.conf
    if ! grep -q "^\[sshd\]" /etc/fail2ban/jail.local 2>/dev/null; then
        printf '\n[sshd]\nenabled = true\nport = ssh\nfilter = sshd\nlogpath = %%(sshd_log)s\nbackend = %%(sshd_backend)s\nmaxretry = 3\nbantime = 7200\n' >> /etc/fail2ban/jail.local
    fi
    systemctl enable --now fail2ban >/dev/null 2>&1 || warn "fail2ban failed to start"
    _fb=0
    for _i in 1 2 3 4 5; do
        fail2ban-client reload >/dev/null 2>&1 && { _fb=1; break; }
        sleep 1
    done
    [ "$_fb" = "1" ] || warn "fail2ban reload failed"
    step "fail2ban jails enabled (sshd, dovecot, postfix-sasl, vsftpd)"
    if [ -f "$here/deploy/fail2ban-filter-nginx-scanner.conf" ] && [ -f "$here/deploy/cwhpanel-fail2ban-scanner.conf" ]; then
        cp "$here/deploy/fail2ban-filter-nginx-scanner.conf" /etc/fail2ban/filter.d/cwhpanel-nginx-scanner.conf
        cp "$here/deploy/cwhpanel-fail2ban-scanner.conf" /etc/fail2ban/jail.d/cwhpanel-scanner.conf
        _fb=0
        for _i in 1 2 3 4 5; do
            fail2ban-client reload >/dev/null 2>&1 && { _fb=1; break; }
            sleep 1
        done
        [ "$_fb" = "1" ] || warn "fail2ban scanner jail reload failed"
        step "fail2ban web-scanner jail enabled (dotfile/shell/cgi/backup probes)"
    fi
fi

chown -R cwhpanel-panel:cwhpanel-panel "$LIVE_DIR/storage" 2>/dev/null || true
chown root:cwhpanel-panel "$LIVE_DIR/.env" 2>/dev/null || true
chmod 640 "$LIVE_DIR/.env" 2>/dev/null || true
[ "$here" = "$LIVE_DIR" ] || cp -a "$LIVE_DIR/.env" "$here/.env" 2>/dev/null || true
FINAL_URL="$(env_get APP_URL "http://localhost/")"
step "turn-up complete: $FINAL_URL (admin on :$ADMIN_PORT_V)"
step "failed units: $(systemctl list-units --state=failed --no-legend | wc -l)"
