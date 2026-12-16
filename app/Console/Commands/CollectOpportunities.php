<?php
namespace App\Console\Commands;
use App\Models\User;
use App\Services\OpportunityCollector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class CollectOpportunities extends Command
{
 protected $signature='opportunities:collect {--source=*} {--owner=} {--dry-run} {--force : Ignore the source refresh interval}';
 protected $description='Collect registered public feeds with isolated failures, deduplication and eligibility review';
 public function handle(OpportunityCollector $collector):int {
  $owner=(int)($this->option('owner') ?: config('marketplace.feeds.jobicy.owner_id'));
  if (!$owner || !User::whereKey($owner)->exists()) {$this->error('Provide an existing --owner or MARKETPLACE_FEED_OWNER_ID.');return 2;}
  $lock=fopen(storage_path('framework/opportunity-collector.lock'),'c');
  if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) {$this->warn('Another collection pass is running.');return 0;}
  $failures=0;
  try {
   $sources=config('opportunity-sources',[]);$selected=$this->option('source');
   foreach ($selected as $key) if (!isset($sources[$key])) {$this->error('Unknown source: '.$key);return 2;}
   foreach ($sources as $key=>$source) {
    if (\Illuminate\Support\Facades\Schema::hasTable('discovery_source_controls') && DB::table('discovery_source_controls')->where('source_key',$key)->where('enabled',false)->exists()) { $this->line($key.': paused by admin'); continue; }
    if (!($source['enabled'] ?? false) || ($selected && !in_array($key,$selected,true))) continue;
    if (!$this->option('force') && !$this->option('dry-run') && DB::table('opportunity_collection_runs')->where('source_key',$key)->where('status','success')->where('created_at','>',now()->subHours($source['interval_hours'] ?? 6))->exists()) {$this->line($key.': not due');continue;}
    $start=now();$result=['fetched'=>0,'accepted'=>0];$error=null;
    try {$result=$collector->collect($key,$source,$owner,(bool)$this->option('dry-run'));$this->info($key.': '.json_encode($result));}
    catch (\Throwable $e) {$failures++;$error=mb_substr($e->getMessage(),0,1000);$this->error($key.': '.$error);}
    if (!$this->option('dry-run')) DB::table('opportunity_collection_runs')->insert(array_merge($result,['source_key'=>$key,'status'=>$error?'failed':'success','error'=>$error,'created_at'=>$start,'updated_at'=>now()]));
   }
  } finally {flock($lock,LOCK_UN);fclose($lock);}
  return $failures?1:0;
 }
}
