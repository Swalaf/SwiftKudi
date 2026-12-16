#!/usr/bin/env bash
# Deploy only the reviewed archive and preserve environment/config values.
set -euo pipefail
archive=${1:?archive required}
expected=${2:?manifest required}
cd /var/www/Swiftkudi
source scripts/app-runtime.sh
exec 9>/var/lock/codex-deploy-Swiftkudi.lock
flock -n 9 || { echo 'SwiftKudi deployment lock is held.' >&2; exit 75; }
kernel_hash=$(sha256sum app/Http/Kernel.php | cut -d ' ' -f 1)
[[ "$kernel_hash" == '929e497945bb43888f9b320caaa334cf59fbb3e23022e4b7dfb45b76ceca0086' ]] || { echo 'Production middleware changed; compare before deploying.' >&2; exit 1; }
actual=$(mktemp)
existing=$(mktemp)
added=$(mktemp)
trap 'rm -f "$actual" "$existing" "$added"' EXIT
tar -tzf "$archive" > "$actual"
cmp -s "$actual" "$expected" || { echo 'Archive differs from reviewed manifest.' >&2; exit 1; }
while IFS= read -r file; do
    case "$file" in
        app/Http/Kernel.php|app/Http/Controllers/HomeController.php|app/Http/Controllers/JobController.php|app/Services/DiscoveryFeed.php|app/Services/FreehireFeed.php|app/Services/JobicyFeed.php|config/marketplace.php|config/discovery-countries.php|public/css/app.css|public/css/discovery.css|public/js/discovery-theme.js|public/images/discovery/creative-team.jpg|public/images/discovery/creative-tools.jpg|resources/views/*.blade.php) ;;
        *) echo "Unexpected release file: $file" >&2; exit 1 ;;
    esac
    case "$file" in *..*|/*) exit 1;; esac
    if test -f "$file"; then printf '%s\n' "$file" >> "$existing"; else printf '%s\n' "$file" >> "$added"; fi
done < "$actual"
if test -f bootstrap/cache/config.php; then printf '%s\n' bootstrap/cache/config.php >> "$existing"; fi
backup="/root/swiftkudi-backups/discovery-before-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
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
tar --no-same-owner -xzf "$archive"
# Patch only the new discovery value in the existing cached configuration.
# Do not rebuild config from .env or .env.production.
php -r '$p="bootstrap/cache/config.php"; if(is_file($p)){ $c=require $p; $c["marketplace"]["discovery_countries"]=require "config/discovery-countries.php"; $t=$p.".discovery-tmp"; file_put_contents($t,"<?php return ".var_export($c,true).";\n"); chmod($t,fileperms($p)&0777); chown($t,fileowner($p)); chgrp($t,filegroup($p)); rename($t,$p); }'
php artisan view:clear >/tmp/swiftkudi-discovery-release.log 2>&1
php artisan view:cache >>/tmp/swiftkudi-discovery-release.log 2>&1
for path in '' jobs services freelancers products growth tasks search login register privacy-policy terms-of-service; do
    curl --max-time 30 -fsS "https://swiftkudi.com/$path" -o /dev/null
done
body=$(curl --max-time 30 -fsS https://swiftkudi.com/)
[[ "$body" == *'css/discovery.css?v='* ]]
[[ "$body" == *'Good work.'* ]]
[[ "$body" == *'creative-team.jpg'* ]]
curl --max-time 30 -fsS 'https://swiftkudi.com/?country=NG' -o /dev/null
curl --max-time 30 -fsS 'https://swiftkudi.com/jobs?country=US' -o /dev/null
trap - ERR
printf 'Discovery redesign deployed; rollback archive: %s\n' "$backup"
