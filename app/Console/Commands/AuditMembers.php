<?php
namespace App\Console\Commands;
use App\Models\User;
use App\Models\ServiceProviderProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class AuditMembers extends Command
{
 protected $signature='swiftkudi:audit-members {--snapshot= : Private server path for pre-release user IDs} {--compare= : Previously saved snapshot}';
 protected $description='Report aggregate membership and verify that pre-release accounts still exist, without exposing names or emails';
 public function handle():int {
  $report=['users'=>User::count(),'profiles'=>ServiceProviderProfile::count(),'available_profiles'=>ServiceProviderProfile::available()->count(),
   'account_types'=>DB::table('users')->selectRaw('account_type, COUNT(*) as total')->groupBy('account_type')->pluck('total','account_type')->all()];
  if ($path=$this->option('snapshot')) {
   if (file_exists($path)) {$this->error('Snapshot already exists.');return 2;}
   file_put_contents($path,json_encode(User::orderBy('id')->pluck('id')->all()),LOCK_EX);chmod($path,0600);
  }
  if ($path=$this->option('compare')) {
   $before=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);$missing=0;
   foreach(array_chunk($before,500) as $ids) $missing+=count($ids)-User::whereIn('id',$ids)->count();
   $report['pre_release_accounts_missing']=$missing;
   $this->line(json_encode($report,JSON_PRETTY_PRINT));return $missing?1:0;
  }
  $this->line(json_encode($report,JSON_PRETTY_PRINT));return 0;
 }
}
