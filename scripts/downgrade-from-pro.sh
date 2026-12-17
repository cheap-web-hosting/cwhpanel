#!/usr/bin/env bash
#
# Convert an installed PRO panel to the FREE edition in place (data-preserving).
#
# Run from the FREE tree or runtime bundle (this tree is the target edition):
#
#   ./scripts/downgrade-from-pro.sh [--live /opt/cwhpanel] [--yes] [--dry-run]
#
# What it does:
#   snapshot (DB + /etc/cwhpanel + live tree) -> maintenance -> stop pro
#   runtimes (OLS backends, PHP masters) -> disable paid services/crons ->
#   hide the spamass milter -> swap the live tree to free (rsync --delete) ->
#   free turn-up (agent, SELinux policy, migrations) -> converge engines
#   (OLS -> nginx), pools, vhosts and mail -> start services -> smoke.
#
# Preserved: all customer data, pro tables/rows, installed RPMs (OLS/spam are
# disabled, not removed). Reversible: re-run scripts/upgrade-from-free.sh from
# the paid tree.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
LIVE=/opt/cwhpanel
ASSUME_YES=0
DRY=0

while [ $# -gt 0 ]; do
    case "$1" in
        --live) LIVE="${2:-}"; shift 2 ;;
        --yes) ASSUME_YES=1; shift ;;
        --dry-run) DRY=1; shift ;;
        -h|--help) sed -n '3,20p' "$0"; exit 0 ;;
        *) echo "unknown argument: $1" >&2; exit 2 ;;
    esac
done

[ "$(id -u)" = 0 ] || { echo "run as root" >&2; exit 2; }
[ -f "$LIVE/.env" ] || { echo "no panel installation at $LIVE" >&2; exit 2; }
grep -q 'APP_EDITION=free' "$here/scripts/turn-up.sh" || { echo "this tree is not the free edition" >&2; exit 2; }

edition="$(grep -E '^APP_EDITION=' "$LIVE/.env" 2>/dev/null | cut -d= -f2- || true)"
if [ -z "$edition" ]; then
    # Legacy installs predate the marker: detect the pro tree by its modules.
    if [ -d "$LIVE/modules/OpenLiteSpeed" ] || [ -d "$LIVE/modules/SpamAssassin" ]; then
        edition=pro
    else
        edition=free
    fi
fi
[ "$edition" = "pro" ] || { echo "$LIVE is not a pro install (edition=$edition)" >&2; exit 2; }
[ -S /run/cwhpanel/agent.sock ] || { echo "agent socket missing (/run/cwhpanel/agent.sock)" >&2; exit 2; }
systemctl is-active --quiet cwhpanel-agent || { echo "cwhpanel-agent is not active" >&2; exit 2; }

if [ "$ASSUME_YES" != "1" ] && [ "$DRY" != "1" ]; then
    printf 'Downgrade %s (pro -> free)? A snapshot is taken first [y/N] ' "$LIVE"
    read -r ans
    case "$ans" in y|Y) ;; *) echo "aborted"; exit 1 ;; esac
fi

TS="$(date +%Y%m%d-%H%M%S)"
SNAP="/var/backups/pre-downgrade-$TS"
mkdir -p "$SNAP"
chmod 700 "$SNAP"

envval() { grep -E "^$1=" "$LIVE/.env" 2>/dev/null | head -1 | cut -d= -f2-; }
DBH="$(envval DB_HOST)"; DBP="$(envval DB_PORT)"; DBN="$(envval DB_DATABASE)"
DBU="$(envval DB_USERNAME)"; DBPW="$(envval DB_PASSWORD)"

echo "== snapshot -> $SNAP"
MYSQL_PWD="$DBPW" mysqldump -h"${DBH:-127.0.0.1}" -P"${DBP:-3306}" -u"${DBU:-root}" \
    --single-transaction --routines --triggers "${DBN:-cwhpanel}" > "$SNAP/db.sql" \
    || { echo "DB snapshot failed; aborting" >&2; exit 1; }
tar czf "$SNAP/etc-cwhpanel.tar.gz" -C / etc/cwhpanel 2>/dev/null || true
tar czf "$SNAP/opt-cwhpanel.tar.gz" -C /opt --exclude='cwhpanel/storage' --exclude='cwhpanel/agent/target' cwhpanel \
    || { echo "tree snapshot failed; aborting" >&2; exit 1; }
echo "   $(du -sh "$SNAP" | cut -f1) in $SNAP"

if [ "$DRY" = "1" ]; then
    echo "== dry run — stopping before any change"
    exit 0
fi

echo "== maintenance window: stopping worker"
systemctl stop cwhpanel-worker cwhpanel-mail-policy 2>/dev/null || true

echo "== stopping pro runtimes (OLS backends + PHP masters)"
for u in $(systemctl list-units --all --plain --no-legend 'cwh-web-*.service' 2>/dev/null | awk '{print $1}'); do
    systemctl stop "$u" 2>/dev/null || true
done
for u in $(systemctl list-units --all --plain --no-legend 'cwh-php-*.service' 2>/dev/null | awk '{print $1}'); do
    systemctl stop "$u" 2>/dev/null || true
done

echo "== disabling paid services/crons"
systemctl disable --now cwhpanel-watchdog.timer 2>/dev/null || true
systemctl stop cwhpanel-watchdog.service 2>/dev/null || true
rm -f /etc/systemd/system/cwhpanel-watchdog.service /etc/systemd/system/cwhpanel-watchdog.timer
rm -f /etc/systemd/system/crond.service.d/cwhpanel-watchdog.conf
rmdir /etc/systemd/system/crond.service.d 2>/dev/null || true
systemctl daemon-reload
rm -f /etc/cron.d/cwhpanel-threat /etc/cron.d/cwhpanel-vulnscan /etc/cron.d/cwhpanel-botshield
systemctl stop spamass-milter spamassassin spamd 2>/dev/null || true
systemctl disable spamd 2>/dev/null || true
# Hide the spamass milter unit/init script from the agent's chain detection.
# The packages stay installed (conversion policy); the upgrade converter
# restores the unit/script.
if [ -f /usr/lib/systemd/system/spamass-milter.service ]; then
    mv /usr/lib/systemd/system/spamass-milter.service /usr/lib/systemd/system/spamass-milter.service.cwhdisabled
fi
if [ -f /etc/init.d/spamass-milter ]; then
    mv /etc/init.d/spamass-milter /etc/init.d/spamass-milter.cwhdisabled
fi
systemctl daemon-reload 2>/dev/null || true

# The paid panel pool lives in the main php-fpm (/etc/php-fpm.d/panel.conf);
# the free edition runs a dedicated php-fpm-panel service. Drop the paid copy
# so the two daemons cannot fight over /run/php-fpm/panel.sock.
rm -f /etc/php-fpm.d/panel.conf

echo "== swapping the live tree to the free edition"
rsync -a --delete --exclude '.env' --exclude 'storage/' --exclude '.git' --exclude 'agent/target' \
    "$here/" "$LIVE/"
if grep -qE '^APP_EDITION=' "$LIVE/.env"; then
    sed -i 's#^APP_EDITION=.*#APP_EDITION=free#' "$LIVE/.env"
else
    echo 'APP_EDITION=free' >> "$LIVE/.env"
fi

# Force the TARGET edition's agent build: rsync preserves source mtimes, so a
# target/ built by the other edition can look "fresh" to cargo and the stale
# binary would be installed (bitten live: the paid conversion kept the free
# agent, which rejects OpenLiteSpeed ops).
rm -rf "$LIVE/agent/target"

DOMAIN="$(grep -E '^APP_URL=' "$LIVE/.env" | sed -E 's#^APP_URL=https?://([^/]+)/?.*#\1#')"
echo "== free turn-up (packages, agent, SELinux policy, migrations)"
( cd "$LIVE" && ./scripts/turn-up.sh --non-interactive ${DOMAIN:+--panel-domain="$DOMAIN"} )

echo "== post-swap convergence (engines, pools, vhosts, mail)"
php "$LIVE/scripts/edition-convert.php" --to-free

systemctl start cwhpanel-worker cwhpanel-mail-policy 2>/dev/null || true
systemctl reset-failed php-fpm 2>/dev/null || true
systemctl reload-or-restart php-fpm 2>/dev/null || true
systemctl start php-fpm-panel 2>/dev/null || true
nginx -t 2>&1 | tail -1

echo
echo "== smoke"
host="${DOMAIN:-localhost}"
curl -sk -o /dev/null -w "   customer login: %{http_code}\n" --max-time 10 "https://127.0.0.1/panel/login" -H "Host: $host" || true
curl -sk -o /dev/null -w "   admin login:    %{http_code}\n" --max-time 10 "https://127.0.0.1:8443/login" -H "Host: $host" || true
echo "   failed units:   $(systemctl list-units --state=failed --no-legend | wc -l)"
echo "   edition:        $(grep -E '^APP_EDITION=' "$LIVE/.env" | cut -d= -f2-)"

cat <<EOF

== downgrade complete (pro -> free)
   snapshot:  $SNAP  (restore: mysql < db.sql; tar xzf opt-cwhpanel.tar.gz -C /opt; tar xzf etc-cwhpanel.tar.gz -C /)
   pro data:  kept (tables/rows untouched); OLS/spam RPMs kept but disabled
   upgrade back: run scripts/upgrade-from-free.sh from the paid tree
EOF
