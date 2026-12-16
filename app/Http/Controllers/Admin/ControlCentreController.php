<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Job,Task,DigitalProduct,ProfessionalService,ServiceProviderProfile};
use App\Services\AdminObservatory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cache};
class ControlCentreController extends Controller {
 public function __construct(){ $this->middleware(['auth','admin']); }
 private function period(Request $r):int{$r->validate(['days'=>'nullable|in:7,30,90']);return (int)$r->query('days',30);}
 public function overview(Request $r,AdminObservatory $o){$data=$o->summary($this->period($r));$sources=$o->sources();$coverage=Cache::remember('admin.coverage.NG',60,fn()=>$o->coverage());return view('admin.control.overview',compact('data','sources','coverage'));}
 public function analytics(Request $r,AdminObservatory $o){$data=$o->summary($this->period($r));return view('admin.control.analytics',compact('data'));}
 public function sources(Request $r,AdminObservatory $o){$r->validate(['country'=>'nullable|in:'.implode(',',array_keys(config('marketplace.discovery_countries')))]);$country=$r->query('country','NG');$sources=$o->sources();$coverage=Cache::remember('admin.coverage.'.$country,60,fn()=>$o->coverage($country));return view('admin.control.sources',compact('sources','coverage','country'));}
 public function sourceAction(Request $r,string $key){
  $source=array_merge(config('opportunity-sources'),config('catalogue-sources'))[$key] ?? null;abort_unless($source,404);
  $data=$r->validate(['action'=>'required|in:pause,resume,refresh']);$action=$data['action'];
  DB::transaction(function()use($key,$action,$r){$row=DB::table('discovery_source_controls')->where('source_key',$key)->lockForUpdate()->first();
   if(!$row){DB::table('discovery_source_controls')->insert(['source_key'=>$key,'enabled'=>true,'created_at'=>now(),'updated_at'=>now()]);$row=DB::table('discovery_source_controls')->where('source_key',$key)->first();}
   $changes=['updated_at'=>now()];
   if($action==='refresh'){
    abort_unless($row->enabled,422,'Resume this source first.');
    if(!$row->requested_at || $row->completed_at && $row->completed_at >= $row->requested_at)$changes['requested_at']=now();
   }else $changes['enabled']=$action==='resume';
   DB::table('discovery_source_controls')->where('source_key',$key)->update($changes);
   $this->audit($r,'source.'.$action,$key,'Source control updated');
  });Cache::forget('admin.coverage.NG');return back()->with('success',$action==='refresh'?'Refresh queued. The collector checks this queue every five minutes; source rate limits still apply.':'Source '.($action==='pause'?'paused. Existing listings retain their normal freshness limits.':'resumed.'));
 }
 private function kinds():array{return ['gigs'=>Job::class,'jobs'=>Job::class,'digital'=>DigitalProduct::class,'physical'=>DigitalProduct::class,'professionals'=>ProfessionalService::class,'artisans'=>ProfessionalService::class,'tasks'=>Task::class,'profiles'=>ServiceProviderProfile::class];}
 public function inventory(Request $r){
  $r->validate(['kind'=>'nullable|in:'.implode(',',array_keys($this->kinds())),'search'=>'nullable|string|max:120','country'=>'nullable|string|size:2','origin'=>'nullable|in:native,external,affiliate,partner','status'=>'nullable|in:active,paused,pending,draft,closed,rejected']);
  $kind=$r->query('kind','gigs');$class=$this->kinds()[$kind];$query=$class::query();
  if($kind==='gigs')$query->gigListings();if($kind==='jobs')$query->whereNotIn('id',Job::select('id')->gigListings());
  if(in_array($kind,['digital','physical']))$query->where('product_kind',$kind);
  if(in_array($kind,['professionals','artisans']))$query->where('provider_kind',$kind==='artisans'?'artisan':'professional');
  if($r->filled('search'))$query->where($kind==='profiles'?'professional_title':'title','like','%'.$r->search.'%');
  if($r->filled('country'))$query->where('country_code',strtoupper($r->country));
  if($kind!=='profiles' && $r->filled('origin'))$query->where('listing_origin',$r->origin);
  if($r->filled('status')){if(in_array($kind,['digital','physical','tasks']))$query->where('is_active',$r->status==='active');elseif($kind==='profiles')$query->where('is_available',$r->status==='active');else $query->where('status',$r->status);}
  $records=$query->latest('id')->paginate(25)->withQueryString();return view('admin.control.inventory',compact('records','kind'));
 }
 public function moderate(Request $r,string $kind,int $id){
  abort_unless(isset($this->kinds()[$kind]),404);$r->validate(['action'=>'required|in:hide,restore','note'=>'required|string|min:8|max:1000']);
  $class=$this->kinds()[$kind];$record=$class::findOrFail($id);
  if($class===Job::class)abort_unless(app(\App\Services\DiscoveryFeed::class)->isGig($record)===($kind==='gigs'),404);
  if($class===DigitalProduct::class)abort_unless($record->product_kind===$kind,404);
  if($class===ProfessionalService::class)abort_unless($record->provider_kind===($kind==='artisans'?'artisan':'professional'),404);
  $restore=$r->action==='restore';
  // Pending/rejected native content must use its established approval workflow.
  if($restore && $class===Task::class && !$record->is_approved)abort(422,'Approve this task in the review workspace first.');
  if($restore && in_array($record->status,['pending','rejected','draft'],true))abort(422,'Use the approval review for this listing first.');
  DB::transaction(function()use($record,$restore,$class,$r,$kind){
   $record->update(in_array($class,[DigitalProduct::class,Task::class],true)?['is_active'=>$restore]:($class===ServiceProviderProfile::class?['is_available'=>$restore]:['status'=>$restore?'active':'paused']));
   $this->audit($r,'listing.'.$r->action,$kind.':'.$record->id,$r->note);
  });Cache::forget('admin.coverage.NG');return back()->with('success','Listing visibility updated. Country, expiry and source freshness checks still apply.');
 }
 private function audit(Request $r,string $action,string $subject,string $note){DB::table('admin_operation_events')->insert(['user_id'=>$r->user()->id,'action'=>$action,'subject'=>$subject,'note'=>$note,'created_at'=>now()]);}
 public function guide(){$events=DB::table('admin_operation_events')->latest('id')->limit(30)->get();return view('admin.control.guide',compact('events'));}
}
