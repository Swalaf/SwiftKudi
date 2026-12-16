<?php
namespace App\Console\Commands;
use App\Models\User;
use App\Services\CatalogueFeed;
use App\Services\MarketplaceFeedImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class CollectCatalogues extends Command
{
 protected $signature='marketplace:collect-catalogues {--owner=} {--source=*} {--dry-run} {--force}';
 protected $description='Refresh attributed digital, physical, professional and artisan catalogues';
 public function handle(CatalogueFeed $feed,MarketplaceFeedImporter $importer):int {
  $owner=(int)($this->option('owner') ?: config('marketplace.feeds.freehire.owner_id'));
  if (!$owner || !User::whereKey($owner)->exists()) {$this->error('Provide an existing feed owner.');return 2;}
  $lock=fopen(storage_path('framework/catalogue-collector.lock'),'c');if (!$lock || !flock($lock,LOCK_EX|LOCK_NB)) return 0;
  $failed=0;
  try {
   $sources=config('catalogue-sources',[]);$selected=$this->option('source');
   foreach ($selected as $key) if (!isset($sources[$key])) {$this->error('Unknown source.');return 2;}
   foreach ($sources as $key=>$source) {
    if (($source['enabled'] ?? true) === false) { $this->line($key.': switched off'); continue; }
    if (\Illuminate\Support\Facades\Schema::hasTable('discovery_source_controls') && DB::table('discovery_source_controls')->where('source_key',$key)->where('enabled',false)->exists()) { $this->line($key.': paused by admin'); continue; }
    if ($selected && !in_array($key,$selected,true)) continue;
    if (!$this->option('force') && DB::table('opportunity_collection_runs')->where('source_key',$key)->where('status','success')->where('created_at','>',now()->subHours($source['interval_hours']))->exists()) continue;
    $start=now();$error=null;$count=0;$accepted=0;
    try {
     $batch=$feed->fetch($source);$count=count($batch['items']);$result=$importer->import($batch['type'],$batch['items'],$owner,$source['name'],(bool)$this->option('dry-run'));
     $accepted=$result['created']+$result['updated'];if ($result['skipped']) throw new \RuntimeException($result['errors'][0]['message']);
     $this->info($key.': fetched '.$count.', accepted '.$accepted);
    } catch(\Throwable $e){$failed++;$error=mb_substr($e->getMessage(),0,1000);$this->error($key.': '.$error);}
    if (!$this->option('dry-run')) DB::table('opportunity_collection_runs')->insert(['source_key'=>$key,'status'=>$error?'failed':'success','fetched'=>$count,'accepted'=>$accepted,'error'=>$error,'created_at'=>$start,'updated_at'=>now()]);
   }
  } finally {flock($lock,LOCK_UN);fclose($lock);}
  return $failed?1:0;
 }
}
