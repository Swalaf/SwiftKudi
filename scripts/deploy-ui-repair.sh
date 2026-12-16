#!/usr/bin/env bash
# Run on alafhost with an absolute path to the reviewed UI repair archive.
set -euo pipefail
archive=${1:?Usage: deploy-ui-repair.sh /absolute/path/to/repair.tar.gz}
app=/var/www/Swiftkudi
exec 9>/var/lock/codex-deploy-Swiftkudi.lock
if ! flock -n 9; then
    echo 'SwiftKudi deployment already in progress. Retry after the owner releases the lock.' >&2
    exit 75
fi
cd "$app"
source scripts/app-runtime.sh
test -f artisan
test -f "$archive"
manifest=$(mktemp /tmp/swiftkudi-ui-manifest.XXXXXX)
trap 'rm -f "$manifest"' EXIT
tar -tzf "$archive" > "$manifest"
while IFS= read -r entry; do
    case "$entry" in
        resources/views/*.blade.php|public/css/app.css|public/css/marketplace.css|resources/css/marketplace.css) ;;
        *) echo "Refusing unexpected archive path: $entry" >&2; exit 1 ;;
    esac
    test -f "$entry" || { echo "Missing rollback file: $entry" >&2; exit 1; }
done < "$manifest"
backup="/root/swiftkudi-backups/ui-before-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
mkdir -p /root/swiftkudi-backups
tar -czf "$backup" -T "$manifest"
rollback() {
    echo "Restoring UI from $backup" >&2
    tar --no-same-owner -xzf "$backup"
    php artisan view:clear > /tmp/swiftkudi-ui-rollback.log 2>&1 || true
}
if ! tar --no-same-owner -xzf "$archive"; then rollback; exit 1; fi
if ! php artisan view:clear > /tmp/swiftkudi-ui-deploy.log 2>&1 || ! php artisan view:cache >> /tmp/swiftkudi-ui-deploy.log 2>&1; then
    rollback; exit 1
fi
body=$(mktemp /tmp/swiftkudi-ui-home.XXXXXX)
if ! curl --max-time 30 -fsS https://swiftkudi.com/ -o "$body"; then rollback; rm -f "$body"; exit 1; fi
if ! grep -q 'css/marketplace.css?v=' "$body" || ! grep -q 'site-header' "$body"; then
    rollback; rm -f "$body"; echo 'Shared layout verification failed.' >&2; exit 1
fi
rm -f "$body"
for path in jobs services products growth tasks search freelancers; do
    if ! curl --max-time 30 -fsS "https://swiftkudi.com/$path" -o /dev/null; then rollback; exit 1; fi
done
printf 'UI deployed; backup=%s\n' "$backup"
