# Give hosting-account shells a private per-user temporary directory instead of
# sharing the world-writable host /tmp (I-8). Panel/app processes already use
# PrivateTmp; interactive/SSH shells and cron read this.
# Root keeps the system temp dir: RPM scriptlets and useradd/usermod run in
# restricted SELinux domains (useradd_t, rpm_script_t) that cannot read
# admin_home_t, so TMPDIR=$HOME/tmp makes them fail to read their own temp
# files during dnf transactions (silent AVC denials; scriptlets can half-run).
if [ "$(id -u)" -eq 0 ]; then
    return 0
fi

[ -d "$HOME" ] || return 0
mkdir -p "$HOME/tmp" 2>/dev/null && chmod 700 "$HOME/tmp" 2>/dev/null
TMPDIR="$HOME/tmp"; TMP="$TMPDIR"; TEMP="$TMPDIR"; export TMPDIR TMP TEMP
