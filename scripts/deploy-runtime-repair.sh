#!/usr/bin/env bash
set -euo pipefail
archive=${1:?}; manifest=${2:?}
cd /var/www/Swiftkudi
source scripts/app-runtime.sh
exec 9>/var/lock/codex-deploy-Swiftkudi.lock
flock -n 9 || exit 75
actual=$(mktemp);existing=$(mktemp);added=$(mktemp)
trap 'rm -f "$actual" "$existing" "$added"' EXIT
tar -tzf "$archive" > "$actual"
cmp -s "$actual" "$manifest" || exit 1
while IFS= read -r f;do
 case "$f" in app/Models/JobBookmark.php|app/Models/JobApplication.php|app/Models/Contract.php|app/Models/ContractMilestone.php|app/Models/NotificationPreference.php|app/Http/Controllers/MyWorkController.php|app/Http/Controllers/ContractController.php|app/Http/Controllers/NotificationPreferenceController.php|app/Services/ContractService.php|app/Services/NotificationManager.php|resources/views/contracts/index.blade.php|resources/views/contracts/show.blade.php|resources/views/my-work/index.blade.php|resources/views/settings/notifications.blade.php|database/migrations/2026_08_27_073700_create_notification_preferences_table.php|database/migrations/2026_08_27_074100_create_contracts_and_milestones_tables.php|database/migrations/2026_08_27_074200_expand_service_provider_profiles_for_freelancer_marketplace.php|app/Http/Controllers/SitemapController.php|app/Http/Controllers/UserNotificationController.php|app/Http/Controllers/SettingsController.php|app/Http/Controllers/ChatController.php|app/Http/Controllers/DisputeController.php|app/Models/Dispute.php|app/Models/EmailDeliveryLog.php|resources/views/admin/settings/email-deliveries.blade.php|database/migrations/2026_08_27_074500_create_email_delivery_logs_table.php|database/migrations/2026_08_27_085700_add_evidence_to_disputes_table.php|resources/views/emails/marketplace-notification-text.blade.php|resources/views/emails/marketplace-notification.blade.php|resources/views/professional-services/partials/workspace-nav.blade.php|resources/views/errors/429.blade.php|app/Http/Controllers/DashboardController.php|app/Http/Controllers/JobController.php) ;;
 *) echo "Unexpected file $f";exit 1;;esac
 if test -f "$f";then echo "$f" >> "$existing";else echo "$f" >> "$added";fi
done < "$actual"
base=/root/swiftkudi-backups/runtime-before-$(date -u +%Y%m%dT%H%M%SZ)
tar -czf "$base.tar.gz" -T "$existing"
cp "$added" "$base.added-files.txt"
php artisan swiftkudi:audit-members --snapshot="$base.member-ids.json" > "$base.audit-before.log" 2>&1
rollback(){ tar --same-owner -xzf "$base.tar.gz";while IFS= read -r f;do rm -f -- "$f";done < "$added";runuser -u apache -- php artisan view:clear >/dev/null 2>&1 || true;echo "Code rollback: $base.tar.gz; additive schema retained"; }
trap rollback ERR
tar --no-same-owner -xzf "$archive"
for migration in 2026_08_27_073700_create_notification_preferences_table.php 2026_08_27_074100_create_contracts_and_milestones_tables.php 2026_08_27_074200_expand_service_provider_profiles_for_freelancer_marketplace.php 2026_08_27_074500_create_email_delivery_logs_table.php 2026_08_27_085700_add_evidence_to_disputes_table.php;do
 php artisan migrate --force --path="database/migrations/$migration" >> "$base.migrations.log" 2>&1
done
runuser -u apache -- php artisan view:clear > "$base.views.log" 2>&1
runuser -u apache -- php artisan view:cache >> "$base.views.log" 2>&1
php artisan swiftkudi:audit-members --compare="$base.member-ids.json" > "$base.audit-after.log" 2>&1
php <<'PHP' 2>/tmp/swiftkudi-repair-class-warnings.log
<?php
require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$missing=[];foreach(Illuminate\Support\Facades\Route::getRoutes() as $route){$target=$route->getAction('controller');if(!$target)continue;[$c,$m]=array_pad(explode('@',$target,2),2,'__invoke');if(!class_exists($c)||!method_exists($c,$m))$missing[]=$target;}
if($missing){echo json_encode($missing);exit(1);}echo 'All controller route targets present'.PHP_EOL;
foreach(['contracts','contract_milestones','notification_preferences'] as $t){if(!Illuminate\Support\Facades\Schema::hasTable($t))exit(2);}
if(!Illuminate\Support\Facades\Schema::hasColumn('service_provider_profiles','slug'))exit(3);
echo 'Workroom and profile schema present'.PHP_EOL;
PHP
for path in '' gigs jobs professionals artisans products freelancers login register;do curl -fsS --max-time 20 "https://swiftkudi.com/$path" -o /dev/null;done
trap - ERR
echo "Runtime repair deployed: $base.tar.gz"
python3 - "$base.audit-after.log" <<'PY'
import sys
from pathlib import Path
print('\n'.join(x for x in Path(sys.argv[1]).read_text(errors='replace').splitlines() if not x.startswith('PHP Deprecated:')))
PY
