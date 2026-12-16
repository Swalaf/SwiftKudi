<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ProcessDiscoveryRequests extends Command {
 protected $signature='discovery:process-requests';protected $description='Process admin-requested source refreshes and prune activity older than 90 days';
 public function handle():int {
  $lock=fopen(storage_path('framework/discovery-requests.lock'),'c');if(!$lock || !flock($lock,LOCK_EX|LOCK_NB))return 0;
  try{
   DB::table('site_activity_events')->where('created_at','<',now()->subDays(90))->delete();
   $rows=DB::table('discovery_source_controls')->where('enabled',true)->whereNotNull('requested_at')->where(function($q){$q->whereNull('completed_at')->orWhereColumn('requested_at','>','completed_at');})->orderBy('requested_at')->limit(3)->get();
   foreach($rows as $row){
    $source=config('opportunity-sources.'.$row->source_key) ?: config('catalogue-sources.'.$row->source_key);if(!$source)continue;
    DB::table('discovery_source_controls')->where('source_key',$row->source_key)->update(['started_at'=>now(),'updated_at'=>now()]);
    $command=config('opportunity-sources.'.$row->source_key)?'opportunities:collect':'marketplace:collect-catalogues';
    try{$code=$this->call($command,['--source'=>[$row->source_key]]);$message=$code===0?'Refresh processed. Sources still within their refresh interval are left cached.':'Source could not complete. Check the latest collection run.';}
    catch(\Throwable $e){$message='Refresh failed. Check source health; retry after the source recovers.';}
    DB::table('discovery_source_controls')->where('source_key',$row->source_key)->update(['completed_at'=>now(),'last_result'=>$message,'updated_at'=>now()]);
   }
  }finally{flock($lock,LOCK_UN);fclose($lock);}return 0;
 }
}
