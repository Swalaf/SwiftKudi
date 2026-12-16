#!/usr/bin/env bash
set -euo pipefail
archive=${1:?}; manifest=${2:?}
cd /var/www/Swiftkudi
source scripts/app-runtime.sh
exec 9>/var/lock/codex-deploy-Swiftkudi.lock
flock -n 9 || exit 75
actual=$(mktemp);existing=$(mktemp);added=$(mktemp)
trap 'rm -f "$actual" "$existing" "$added" "${member_snapshot:-}"' EXIT
tar -tzf "$archive" > "$actual"
cmp -s "$actual" "$manifest" || exit 1
while IFS= read -r f;do
 case "$f" in
  app/Http/Controllers/Admin/ControlCentreController.php|app/Http/Controllers/AdminController.php|app/Http/Controllers/HomeController.php|app/Http/Kernel.php|app/Http/Middleware/MeasureSiteActivity.php|app/Services/AdminObservatory.php|app/Services/HimalayasFeed.php|app/Services/MarketplaceFeedImporter.php|app/Services/OpportunityCollector.php|app/Console/Commands/CollectOpportunities.php|app/Console/Commands/CollectCatalogues.php|app/Console/Commands/ProcessDiscoveryRequests.php|app/Console/Kernel.php|config/admin-navigation.php|config/opportunity-sources.php|config/catalogue-sources.php|database/migrations/2026_10_21_100000_create_admin_observability_tables.php|resources/views/layouts/admin.blade.php|resources/views/admin/users.blade.php|resources/views/admin/analytics.blade.php|resources/views/admin/control/overview.blade.php|resources/views/admin/control/analytics.blade.php|resources/views/admin/control/sources.blade.php|resources/views/admin/control/coverage.blade.php|resources/views/admin/control/inventory.blade.php|resources/views/admin/control/guide.blade.php|resources/views/discovery/home-service-card.blade.php|resources/views/landing.blade.php|resources/views/jobs/show.blade.php|resources/views/legal/privacy.blade.php|public/css/admin.css|public/css/discovery.css|routes/web.php|resources/views/discovery/gig-card.blade.php|resources/views/opportunities/intake.blade.php|resources/views/admin/professional-service-details.blade.php|app/Services/DiscoveryFeed.php|app/Services/CatalogueFeed.php|app/Services/OpenStreetMapFeed.php|app/Http/Controllers/MatchingController.php|app/Http/Controllers/JobController.php|app/Services/Matchmaker.php|database/migrations/2026_10_21_120000_create_discovery_profiles_table.php|resources/views/matching/shell.blade.php|resources/views/matching/start.blade.php|resources/views/matching/results.blade.php|resources/views/jobs/create.blade.php|resources/views/dashboard.blade.php|resources/views/professional-services/edit-profile.blade.php|public/css/matching.css|public/js/matching.js|public/js/quick-workflows.js|app/Http/Middleware/SecurityHeaders.php|app/Http/Controllers/Admin/MarketplaceController.php) ;;
 *) echo "Unexpected file $f";exit 1;;esac
 if test -f "$f";then echo "$f" >> "$existing";else echo "$f" >> "$added";fi
done < "$actual"
base=/root/swiftkudi-backups/admin-discovery-before-$(date -u +%Y%m%dT%H%M%SZ)
cronfile=/etc/cron.d/swiftkudi-admin-refresh
exec 8>/var/lock/codex-deploy-global.lock
flock -n 8 || exit 75
tar -czf "$base.tar.gz" -T "$existing"
cp "$added" "$base.added-files.txt"
if test -f "$cronfile";then cp -p "$cronfile" "$base.cron";fi
runuser=$(stat -c '%U' storage)
member_snapshot=$(mktemp /tmp/swiftkudi-member-snapshot.XXXXXX)
chown "$runuser" "$member_snapshot"
php -d error_reporting=24575 artisan swiftkudi:audit-members --snapshot="$member_snapshot" > "$base.audit-before.log" 2>&1
cp "$member_snapshot" "$base.member-ids.json"
rollback(){ tar --same-owner -xzf "$base.tar.gz";while IFS= read -r f;do rm -f -- "$f";done < "$added";if test -f "$base.cron";then cp -p "$base.cron" "$cronfile";else rm -f "$cronfile";fi;runuser -u "$runuser" -- php artisan view:clear >/dev/null 2>&1 || true;php artisan route:clear >/dev/null 2>&1 || true;php artisan config:clear >/dev/null 2>&1 || true;echo "Code rollback: $base.tar.gz; additive schema retained"; }
trap rollback ERR
tar --no-same-owner -xzf "$archive"
php -d error_reporting=24575 artisan migrate --force --path=database/migrations/2026_10_21_100000_create_admin_observability_tables.php > "$base.migration.log" 2>&1
php -d error_reporting=24575 artisan migrate --force --path=database/migrations/2026_10_21_120000_create_discovery_profiles_table.php >> "$base.migration.log" 2>&1
php -d error_reporting=24575 artisan config:clear >> "$base.migration.log" 2>&1
php -d error_reporting=24575 artisan route:clear >> "$base.migration.log" 2>&1
runuser -u "$runuser" -- php artisan view:clear > "$base.views.log" 2>&1
runuser -u "$runuser" -- php artisan view:cache >> "$base.views.log" 2>&1
php <<'PHP' 2>/tmp/swiftkudi-admin-verify-warnings.log
<?php
require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach(Illuminate\Support\Facades\Route::getRoutes() as $route){$target=$route->getAction('controller');if(!$target)continue;[$c,$m]=array_pad(explode('@',$target,2),2,'__invoke');if(!class_exists($c)||!method_exists($c,$m)){echo 'Missing '.$target;exit(1);}}
$user=App\Models\User::where('is_admin',true)->firstOrFail();Illuminate\Support\Facades\Auth::setUser($user);$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
foreach(['/admin','/admin/analytics','/admin/control/inventory','/admin/control/sources','/admin/control/guide','/admin/users','/admin/settings','/admin/marketplace/features','/?country=NG','/gigs?country=NG','/jobs?country=NG','/match'] as $path){
 $request=Illuminate\Http\Request::create('https://swiftkudi.com'.$path,'GET');$request->setUserResolver(fn()=>$user);$response=$kernel->handle($request);$html=$response->getContent();echo $path.' status='.$response->getStatusCode().PHP_EOL;
 if($response->getStatusCode()!==200)exit(2);
 if($path==='/admin' && (!str_contains($html,'css/admin.css') || str_contains($html,'css/discovery.css')))exit(3);
}
echo 'All controller targets and admin HTTP checks passed'.PHP_EOL;
PHP
php scripts/verify-runtime.php > "$base.runtime.log" 2>&1
for path in '' gigs jobs professionals artisans products physical-products opportunities match;do curl -A SwiftKudiHealthBot -fsS --max-time 30 "https://swiftkudi.com/$path?country=NG" -o /dev/null;done
curl -A SwiftKudiHealthBot -fsS --max-time 20 'https://swiftkudi.com/css/admin.css' | cmp - public/css/admin.css
php -d error_reporting=24575 artisan swiftkudi:audit-members --compare="$member_snapshot" > "$base.audit-after.log" 2>&1
if ! systemctl is-active --quiet crond && ! systemctl is-active --quiet cron;then echo 'Cron daemon is not active';false;fi
phpbin=$(type -P php)
cat > "$cronfile" <<EOF
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
*/5 * * * * $runuser cd /var/www/Swiftkudi && $phpbin artisan discovery:process-requests >> /var/www/Swiftkudi/storage/logs/discovery-requests.log 2>&1
EOF
chmod 0644 "$cronfile"
touch storage/framework/discovery-requests.lock
chown "$runuser" storage/framework/discovery-requests.lock
trap - ERR
flock -u 8
echo "Admin/discovery release deployed: $base.tar.gz"
if test "${3:-}" = --skip-collectors;then exit 0;fi
# Upstream availability cannot undo a healthy code release. Existing six-hour collectors remain intact.
runuser -u "$runuser" -- "$phpbin" artisan opportunities:collect --source=himalayas-ng-projects --source=himalayas-ng-jobs > /tmp/swiftkudi-admin-opportunity-run.log 2>&1 || echo 'One or more new sources need attention.'
runuser -u "$runuser" -- "$phpbin" artisan marketplace:collect-catalogues > /tmp/swiftkudi-admin-catalogue-run.log 2>&1 || echo 'One or more catalogues need attention.'
php <<'PHP' 2>/tmp/swiftkudi-admin-coverage-warnings.log
<?php
require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
Illuminate\Support\Facades\Cache::forget('admin.coverage.NG');foreach(app(App\Services\AdminObservatory::class)->coverage('NG') as $row)echo json_encode($row).PHP_EOL;
echo 'users='.App\Models\User::count().PHP_EOL;
PHP
