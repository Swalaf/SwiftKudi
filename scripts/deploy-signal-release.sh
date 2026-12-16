#!/usr/bin/env bash
# Deploy only the reviewed archive and preserve environment/config values.
set -euo pipefail
archive=${1:?archive required}
expected=${2:?manifest required}
cd /var/www/Swiftkudi
source scripts/app-runtime.sh
exec 9>/var/lock/codex-deploy-Swiftkudi.lock
flock -n 9 || { echo 'SwiftKudi deployment lock is held.' >&2; exit 75; }
actual=$(mktemp)
existing=$(mktemp)
added=$(mktemp)
trap 'rm -f "$actual" "$existing" "$added"' EXIT
tar -tzf "$archive" > "$actual"
cmp -s "$actual" "$expected" || { echo 'Archive differs from reviewed manifest.' >&2; exit 1; }
while IFS= read -r file; do
    case "$file" in
        app/Http/Controllers/*.php|app/Services/*.php|app/Models/User.php|app/Http/Middleware/EnsureEarnerAccess.php|routes/web.php|database/migrations/2026_10_20_130000_add_discovery_preferences_to_users.php|public/css/app.css|public/css/discovery.css|resources/views/*.blade.php) ;;
        *) echo "Unexpected release file: $file" >&2; exit 1 ;;
    esac
    case "$file" in *..*|/*) exit 1;; esac
    if test -f "$file"; then printf '%s\n' "$file" >> "$existing"; else printf '%s\n' "$file" >> "$added"; fi
done < "$actual"
for route_cache in bootstrap/cache/routes*.php; do
    if test -f "$route_cache"; then printf '%s\n' "$route_cache" >> "$existing"; fi
done
if test -f bootstrap/cache/config.php; then printf '%s\n' bootstrap/cache/config.php >> "$existing"; fi
backup="/root/swiftkudi-backups/signal-before-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
mkdir -p /root/swiftkudi-backups
tar -czf "$backup" -T "$existing"
cp "$added" "${backup%.tar.gz}.added-files.txt"
rollback() {
    tar --same-owner -xzf "$backup"
    while IFS= read -r file; do rm -f -- "$file"; done < "$added"
    php artisan view:clear >/tmp/swiftkudi-discovery-rollback.log 2>&1 || true
    echo "Release rolled back to $backup" >&2
}
trap 'rollback' ERR
# Apply only the additive preference migration before loading code that writes these fields.
# Code rollback leaves the nullable columns in place; it never drops member data.
tar --no-same-owner -xzf "$archive" database/migrations/2026_10_20_130000_add_discovery_preferences_to_users.php
php artisan migrate --force --path=database/migrations/2026_10_20_130000_add_discovery_preferences_to_users.php >/tmp/swiftkudi-signal-migration.log 2>&1
tar --no-same-owner -xzf "$archive"
php artisan route:clear >/tmp/swiftkudi-signal-routes.log 2>&1
php artisan view:clear >/tmp/swiftkudi-discovery-release.log 2>&1
php artisan view:cache >>/tmp/swiftkudi-discovery-release.log 2>&1
for path in '' gigs jobs services freelancers products growth tasks search login register privacy-policy terms-of-service; do
    curl --max-time 30 -fsS "https://swiftkudi.com/$path" -o /dev/null
done
body=$(curl --max-time 30 -fsS https://swiftkudi.com/)
[[ "$body" == *'css/discovery.css?v='* ]]
[[ "$body" == *'Less searching.'* ]]
[[ "$body" == *'/gigs'* ]]
curl --max-time 30 -fsS 'https://swiftkudi.com/?country=NG' -o /dev/null
curl --max-time 30 -fsS 'https://swiftkudi.com/jobs?country=US' -o /dev/null
trap - ERR
printf 'Signal project board deployed; rollback archive: %s\n' "$backup"
