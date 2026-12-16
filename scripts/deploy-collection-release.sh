#!/usr/bin/env bash
set -euo pipefail
archive=${1:?archive required}
manifest=${2:?manifest required}
cd /var/www/Swiftkudi
source scripts/app-runtime.sh
exec 9>/var/lock/codex-deploy-Swiftkudi.lock
flock -n 9 || exit 75
actual=$(mktemp);existing=$(mktemp);added=$(mktemp)
trap 'rm -f "$actual" "$existing" "$added"' EXIT
tar -tzf "$archive" > "$actual"
cmp -s "$actual" "$manifest" || { echo 'Release manifest mismatch';exit 1; }
while IFS= read -r file;do
 case "$file" in
  app/Console/Commands/CollectOpportunities.php|app/Console/Commands/ReviewOpportunities.php|app/Console/Commands/CollectCatalogues.php|app/Console/Commands/AuditMembers.php|app/Models/Job.php|app/Models/OpportunityCandidate.php|app/Models/DigitalProduct.php|app/Models/ProfessionalService.php|app/Models/ServiceProviderProfile.php|app/Services/*.php|app/Http/Controllers/*.php|config/opportunity-sources.php|config/catalogue-sources.php|config/reviewed-opportunities.php|database/migrations/2026_10_20_150000_create_opportunity_collection_tables.php|database/migrations/2026_10_20_160000_separate_marketplace_listing_kinds.php|resources/views/*.blade.php|public/css/discovery.css|routes/web.php) ;;
  *) echo "Unexpected release path: $file";exit 1;;
 esac
 case "$file" in *..*|/*) exit 1;;esac
 if test -f "$file";then printf '%s\n' "$file" >> "$existing";else printf '%s\n' "$file" >> "$added";fi
done < "$actual"
for file in bootstrap/cache/config.php bootstrap/cache/routes*.php;do
 if test -f "$file";then printf '%s\n' "$file" >> "$existing";fi
done
stamp=$(date -u +%Y%m%dT%H%M%SZ)
base="/root/swiftkudi-backups/collection-before-$stamp"
mkdir -p /root/swiftkudi-backups
tar -czf "$base.tar.gz" -T "$existing"
cp "$added" "$base.added-files.txt"
cronfile=/etc/cron.d/swiftkudi-collectors
if test -f "$cronfile";then cp -p "$cronfile" "$base.cron";fi
export SWIFTKUDI_MEMBER_SNAPSHOT="$base.member-ids.json"
php -d error_reporting=24575 <<'PHP'
<?php
require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
file_put_contents(getenv('SWIFTKUDI_MEMBER_SNAPSHOT'),json_encode(App\Models\User::orderBy('id')->pluck('id')->all()));chmod(getenv('SWIFTKUDI_MEMBER_SNAPSHOT'),0600);
echo 'Pre-release member count: '.App\Models\User::count().PHP_EOL;
foreach(['JobBookmark','Contract','ContractMilestone','NotificationPreference'] as $class){if(!class_exists('App\\Models\\'.$class)){fwrite(STDERR,'Missing runtime dependency '.$class."\n");exit(1);}}
if(!Illuminate\Support\Facades\Schema::hasColumn('service_provider_profiles','slug')){fwrite(STDERR,"Missing provider profile schema; run runtime repair first\n");exit(1);}
PHP
rollback(){
 tar --same-owner -xzf "$base.tar.gz"
 while IFS= read -r file;do rm -f -- "$file";done < "$added"
 if test -f "$base.cron";then cp -p "$base.cron" "$cronfile";else rm -f "$cronfile";fi
 php -d error_reporting=24575 artisan view:clear >/tmp/swiftkudi-collection-rollback.log 2>&1 || true
 echo "Code rolled back: $base.tar.gz. Additive schema and collected records retained." >&2
}
trap 'rollback' ERR
# Run only reviewed additive migrations; never fresh, reset, seed or drop member data.
tar --no-same-owner -xzf "$archive" database/migrations/2026_10_20_150000_create_opportunity_collection_tables.php database/migrations/2026_10_20_160000_separate_marketplace_listing_kinds.php
php -d error_reporting=24575 artisan migrate --force --path=database/migrations/2026_10_20_150000_create_opportunity_collection_tables.php >/tmp/swiftkudi-collection-migration.log 2>&1
php -d error_reporting=24575 artisan migrate --force --path=database/migrations/2026_10_20_160000_separate_marketplace_listing_kinds.php >>/tmp/swiftkudi-collection-migration.log 2>&1
php -d error_reporting=24575 artisan route:clear >/dev/null
tar --no-same-owner -xzf "$archive"
# Preserve cached production values. Do not rebuild config from environment placeholders.
php -d error_reporting=24575 <<'PHP'
<?php
$p='bootstrap/cache/config.php';if(file_exists($p)){$config=require $p;$config['opportunity-sources']=require 'config/opportunity-sources.php';$config['catalogue-sources']=require 'config/catalogue-sources.php';file_put_contents($p,'<?php return '.var_export($config,true).';'.PHP_EOL,LOCK_EX);}
PHP
runuser -u "$(stat -c %U storage)" -- php artisan view:clear >/tmp/swiftkudi-collection-views.log 2>&1
runuser -u "$(stat -c %U storage)" -- php artisan view:cache >>/tmp/swiftkudi-collection-views.log 2>&1
php -d error_reporting=24575 artisan swiftkudi:audit-members --compare="$SWIFTKUDI_MEMBER_SNAPSHOT"
for path in '' gigs jobs professionals artisans products physical-products opportunities freelancers login register;do curl -fsS --max-time 30 "https://swiftkudi.com/$path" -o /dev/null;done
curl -fsS --max-time 30 'https://swiftkudi.com/opportunities?country=NG&type=customer-service' -o /dev/null
# Use a dedicated cron file: preserve every existing job and other application.
if ! systemctl is-active --quiet crond && ! systemctl is-active --quiet cron;then echo 'Cron daemon is not active; refusing to claim automated collection.';false;fi
exec 8>/var/lock/codex-deploy-global.lock
flock -n 8 || { echo 'Global cron configuration is busy.';false; }
phpbin=$(type -P php)
runuser=$(stat -c '%U' storage)
cat > "$cronfile" <<EOF
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
17 */6 * * * $runuser cd /var/www/Swiftkudi && $phpbin artisan opportunities:collect >> /var/www/Swiftkudi/storage/logs/opportunity-collector.log 2>&1
43 */6 * * * $runuser cd /var/www/Swiftkudi && $phpbin artisan marketplace:collect-catalogues >> /var/www/Swiftkudi/storage/logs/catalogue-collector.log 2>&1
EOF
chmod 0644 "$cronfile"
flock -u 8
# Use the same account for initial and recurring runs so process-lock ownership matches.
touch storage/framework/opportunity-collector.lock storage/framework/catalogue-collector.lock
chown "$runuser" storage/framework/opportunity-collector.lock storage/framework/catalogue-collector.lock
# First collection runs are separate from deployment health: upstream failure must not undo a healthy site.
trap - ERR
runuser -u "$runuser" -- "$phpbin" artisan opportunities:collect >/tmp/swiftkudi-first-opportunity-run.log 2>&1 || echo 'Some opportunity sources need review; see intake health.'
runuser -u "$runuser" -- "$phpbin" artisan marketplace:collect-catalogues >/tmp/swiftkudi-first-catalogue-run.log 2>&1 || echo 'Some catalogue sources need review; see intake health.'
php -d error_reporting=24575 artisan swiftkudi:audit-members --compare="$SWIFTKUDI_MEMBER_SNAPSHOT"
printf 'Collection release deployed. Backup: %s.tar.gz\nCron installed: %s\n' "$base" "$cronfile"
