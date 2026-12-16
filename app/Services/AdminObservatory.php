<?php
namespace App\Services;
use App\Models\{User,Job,Task,DigitalProduct,ProfessionalService,OpportunityCandidate};
use Illuminate\Support\Facades\{DB,Schema};
class AdminObservatory {
 public function summary(int $days=30):array {
  $since=now()->subDays($days);$ready=Schema::hasTable('site_activity_events');
  $all=$ready?DB::table('site_activity_events')->where('created_at','>=',$since):null;
  // Real people only: bots never confirm (see MeasureSiteActivity and the is_human migration).
  $human=$ready && Schema::hasColumn('site_activity_events','is_human');
  $events=$all?($human?(clone $all)->where('is_human',true):$all):null;
  $members=User::where('is_admin',false);
  $metrics=['members'=>(clone $members)->count(),'new_members'=>(clone $members)->where('created_at','>=',$since)->count(),
   'online'=>(clone $members)->where('last_activity_at','>=',now()->subMinutes(15))->count(),
   'active'=>(clone $members)->where('last_activity_at','>=',$since)->count(),
   'dormant'=>(clone $members)->whereNotNull('last_activity_at')->where('last_activity_at','<',now()->subDays(30))->count(),
   'unknown_activity'=>(clone $members)->whereNull('last_activity_at')->count(),
   'suspended'=>(clone $members)->where('is_suspended',true)->count(),
   'onboarding_incomplete'=>(clone $members)->where('onboarding_completed',false)->count(),
   'pageviews'=>$events?(clone $events)->count():0,
   'visitors'=>$events?(clone $events)->distinct()->count('visitor_hash'):0,
   'errors'=>$events?(clone $events)->where('status_code','>=',500)->count():0,
   'response_ms'=>$events?(int)(clone $events)->avg('duration_ms'):0,
   'bot_views'=>$all&&$human?(clone $all)->where(fn($q)=>$q->whereNull('is_human')->orWhere('is_human',false))->count():0];
  $metrics['matching_sessions']=$events?(clone $events)->where('route_name','matching.results')->distinct()->count('visitor_hash'):0;
  $metrics['saved_match_profiles']=Schema::hasTable('discovery_profiles')?DB::table('discovery_profiles')->count():0;
  $daily=[];
  $counts=$events?(clone $events)->selectRaw('DATE(created_at) as day, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')->groupByRaw('DATE(created_at)')->get()->keyBy('day'):collect();
  $signups=(clone $members)->where('created_at','>=',$since)->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->get()->keyBy('day');
  for($i=$days-1;$i>=0;$i--){$date=now()->subDays($i)->toDateString();$daily[]=['day'=>$date,'views'=>$counts[$date]->views ?? 0,'visitors'=>$counts[$date]->visitors ?? 0,'signups'=>$signups[$date]->total ?? 0];}
  $breakdowns=[];foreach(['feature','country_code','referrer_host','device','route_name'] as $field)$breakdowns[$field]=$events?(clone $events)->select($field)->selectRaw('COUNT(*) as total')->groupBy($field)->orderByDesc('total')->limit(15)->get():collect();
  $first=$ready?DB::table('site_activity_events')->min('created_at'):null;
  $queue=[];foreach(['task_completions'=>'Completions awaiting review','withdrawals'=>'Withdrawal requests'] as $table=>$label)$queue[]=['label'=>$label,'count'=>DB::table($table)->where('status','pending')->count(),'url'=>route($table==='withdrawals'?'admin.withdrawals':'admin.completions')];
  $queue[]=['label'=>'Opportunities to review','count'=>OpportunityCandidate::where('status','pending')->count(),'url'=>route('opportunities.intake')];
  $queue[]=['label'=>'Services awaiting approval','count'=>ProfessionalService::where('status','pending')->count(),'url'=>route('admin.professional-services',['status'=>'pending'])];
  $queue[]=['label'=>'Tasks awaiting approval','count'=>Task::where('is_approved',false)->where('is_active',true)->count(),'url'=>route('admin.tasks',['status'=>'pending'])];
  $clicks=Schema::hasTable('marketplace_outbound_clicks')?DB::table('marketplace_outbound_clicks')->where('created_at','>=',$since)->count():0;
  $applications=DB::table('job_applications')->where('created_at','>=',$since)->count();
  return compact('metrics','daily','breakdowns','first','ready','queue','clicks','applications','days');
 }
 public function coverage(string $country='NG'):array {
  $result=[];$discovery=app(DiscoveryFeed::class);
  foreach(['gigs'=>Job::active()->gigListings(),'jobs'=>Job::active()->whereNotIn('id',Job::select('id')->gigListings()),'professionals'=>ProfessionalService::active()->where('provider_kind','professional'),'artisans'=>ProfessionalService::active()->where('provider_kind','artisan'),'digital'=>DigitalProduct::active()->where('product_kind','digital'),'physical'=>DigitalProduct::active()->where('product_kind','physical'),'tasks'=>Task::active()->where('is_sample',false)] as $kind=>$query){
   $row=['kind'=>$kind,'active'=>0,'eligible'=>0,'stale'=>0,'old'=>0,'restricted'=>0];
   $query->chunkById(200,function($records)use(&$row,$country,$discovery){foreach($records as $record){$row['active']++;if($discovery->eligible($record,$country))$row['eligible']++;elseif($record->is_external && (!$record->source_checked_at || $record->source_checked_at->lt(now()->subHours(48))))$row['stale']++;elseif($record instanceof Job && $record->is_external && (!$record->published_at || $record->published_at->lt(now()->subDays(7))))$row['old']++;else $row['restricted']++;}});
   $result[]=$row;
  }return $result;
 }
 public function sources():array {
  $controls=Schema::hasTable('discovery_source_controls')?DB::table('discovery_source_controls')->get()->keyBy('source_key'):collect();$rows=[];
  foreach(array_merge(config('opportunity-sources',[]),config('catalogue-sources',[])) as $key=>$source){
   $run=DB::table('opportunity_collection_runs')->where('source_key',$key)->latest('id')->first();$control=$controls[$key] ?? null;
   $enabled=($source['enabled'] ?? true)&&($control->enabled ?? true);
   $state=!$enabled?'paused':(!$run?'not-run':($run->status==='failed'?'failed':(\Illuminate\Support\Carbon::parse($run->created_at)->lt(now()->subHours(($source['interval_hours'] ?? 6)*2))?'overdue':'healthy')));
   $rows[]=compact('key','source','run','control','state','enabled');
  }return $rows;
 }
}
