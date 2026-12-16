<?php
namespace App\Console\Commands;
use App\Models\{Job,ProfessionalService,DigitalProduct,OpportunityCandidate};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
class MaintainDiscovery extends Command {
 protected $signature='discovery:maintain';
 protected $description='Retire explicitly expired imports without deleting listings, members or application history';
 public function handle():int {
  $counts=[];
  foreach(['jobs'=>Job::class,'services'=>ProfessionalService::class,'products'=>DigitalProduct::class] as $kind=>$model){
   $q=$model::query()->whereIn('listing_origin',['external','affiliate','partner'])->whereNotNull('source_expires_at')->where('source_expires_at','<=',now());
   $counts[$kind]=$kind==='products'?$q->where('is_active',true)->update(['is_active'=>false]):$q->where('status','active')->update(['status'=>$kind==='services'?'paused':'closed']);
  }
  $counts['candidates']=OpportunityCandidate::whereNotNull('deadline')->where('deadline','<=',now())->whereNotIn('status',['expired','rejected'])->update(['status'=>'expired']);
  Cache::put('discovery.maintenance',['checked_at'=>now()->toIso8601String(),'retired'=>$counts],now()->addDays(7));
  $this->info(json_encode($counts));return 0;
 }
}
