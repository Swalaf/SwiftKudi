#!/usr/bin/env bash
set -uo pipefail
cd /var/www/Swiftkudi || exit 1
source scripts/app-runtime.sh
exec 9</var/lock/codex-deploy-Swiftkudi.lock
# Share the deployment lock without modifying its file or ownership.
flock -n 9 || exit 0
logfile=$(mktemp storage/logs/runtime-health.XXXXXX)
result=0
php scripts/verify-runtime.php > "$logfile" 2>&1 || result=$?
if test "$result" = 0;then curl -A SwiftKudiHealthBot -fsS --max-time 30 https://swiftkudi.com/ -o /dev/null >> "$logfile" 2>&1 || result=$?;fi
stamp=$(date +%s)
printf '{"timestamp":%s,"status":%s}\n' "$stamp" "$result" > storage/framework/runtime-health.json.tmp
mv storage/framework/runtime-health.json.tmp storage/framework/runtime-health.json
mv "$logfile" storage/logs/runtime-health-latest.log
if test "$result" != 0;then echo "SwiftKudi runtime health failed (code $result); see storage/logs/runtime-health-latest.log" >&2;fi
exit "$result"
