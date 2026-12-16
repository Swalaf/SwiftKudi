<?php
namespace App\Http\Controllers;
use App\Services\{PersonalExperience,Matchmaker,OpportunityContact,DiscoveryFeed};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PersonalExperienceController extends Controller {
 public function index(Request $r,PersonalExperience $service,Matchmaker $maker){
  $r->validate(['goal'=>'nullable|in:gigs,jobs,hire,shop']);$preferences=$service->preferences($r);if($r->filled('goal'))$preferences['goal']=$r->query('goal');if($r->has('country'))$preferences['country']=app(DiscoveryFeed::class)->country($r);$matches=collect();
  if($preferences['country'])$matches=$maker->find(array_merge($preferences,['_user_id'=>$r->user()?->id]));
  $savedIds=$r->user()?\App\Models\JobBookmark::where('user_id',$r->user()->id)->pluck('job_id')->all():[];return view('personal.index',compact('preferences','matches','savedIds'));
 }
 public function preferences(Request $r,PersonalExperience $service){
  $p=$r->validate(['goal'=>'required|in:gigs,jobs,hire,shop','focus'=>'required|in:'.implode(',',array_keys(Matchmaker::FOCUS)),'country'=>'required|in:'.implode(',',array_keys(config('marketplace.discovery_countries'))),'skills'=>'nullable|string|max:250','experience'=>'required|in:any,entry,intermediate,expert','work_mode'=>'required|in:any,remote,local','min_pay'=>'nullable|numeric|min:0|max:100000000','max_price'=>'nullable|numeric|min:0|max:100000000','currency'=>'required|in:NGN,USD,EUR,GBP','pay_period'=>'nullable|in:any,hourly,weekly,monthly,annual,yearly','max_age'=>'required|in:1,3,7','direct_only'=>'nullable|boolean','alerts'=>'nullable|boolean','city'=>'nullable|string|max:100','provider_kind'=>'nullable|in:all,professional,artisan','product_kind'=>'nullable|in:all,digital,physical']);
  if(!empty($p['min_pay']) && in_array($p['pay_period'] ?? 'any',['any',''],true))throw \Illuminate\Validation\ValidationException::withMessages(['pay_period'=>'Choose a pay period when setting minimum pay.']);
  $p['direct_only']=$r->boolean('direct_only');$p['alerts']=$r->boolean('alerts');$p['keywords']='';
  $service->save($r,$p);return redirect()->route('personal.index')->with('success','Your feed now follows these preferences. You can change them anytime.');
 }
 public function feedback(Request $r,PersonalExperience $service){
  $p=$r->validate(['listing_type'=>'required|in:job,service,product','listing_id'=>'required|integer|min:1','action'=>'required|in:irrelevant,hide_provider,applied,useful,report']);
  $record=$service->listing($p['listing_type'],$p['listing_id']);
  DB::table('discovery_feedback')->updateOrInsert(['user_id'=>$r->user()->id]+$p,['provider_key'=>$service->providerKey($record),'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success',$p['action']==='report'?'Reported for admin review.':'Your feedback is saved.');
 }
 public function clearFeedback(Request $r){DB::table('discovery_feedback')->where('user_id',$r->user()->id)->delete();return back()->with('success','Hidden listings and providers restored.');}
 public function desk(Request $r){
  $profile=DB::table('application_profiles')->where('user_id',$r->user()->id)->first();
  $savedJobs=\App\Models\Job::whereHas('bookmarks',fn($q)=>$q->where('user_id',$r->user()->id))->latest()->limit(20)->get();
  $attempts=DB::table('contact_attempts')->where('user_id',$r->user()->id)->latest()->paginate(15);
  $requests=DB::table('assistance_requests')->where('user_id',$r->user()->id)->latest()->get();
  return view('personal.desk',compact('profile','attempts','requests','savedJobs'));
 }
 public function profile(Request $r){
  $p=$r->validate(['intro'=>'required|string|max:3000','portfolio'=>'nullable|url|max:500','cv_url'=>'nullable|url|max:500','availability'=>'nullable|string|max:150']);
  $intro=$p['intro'];if(!empty($p['cv_url']))$intro.="\n\nCV: ".$p['cv_url'];if(!empty($p['portfolio']))$intro.="\n\nPortfolio: ".$p['portfolio'];if(!empty($p['availability']))$intro.="\nAvailability: ".$p['availability'];
  DB::table('application_profiles')->updateOrInsert(['user_id'=>$r->user()->id],['intro'=>$intro,'created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','Your reusable application note is saved privately.');
 }
 public function contact(Request $r,string $type,int $id,PersonalExperience $service,OpportunityContact $contact){
  $record=$service->listing($type,$id);abort_unless(app(DiscoveryFeed::class)->eligible($record,app(DiscoveryFeed::class)->country($r)),403,'This listing is not currently eligible.');
  // One free listing a month; after that the page offers the one-tap unlock instead of the details.
  $pass=app(\App\Services\SwiftKudiPass::class);
  if(!$pass->mayReach($r->user(),$type,$id))return view('pass.unlock',['action'=>$pass::reachAction($type),'title'=>$record->title ?? $record->name ?? 'This listing']);
  $pass->recordReach($r->user(),$type,$id);
  $profile=DB::table('application_profiles')->where('user_id',$r->user()->id)->first();$message=$contact->draft($record,$profile?['intro'=>$profile->intro]:null);$details=$contact->details($record);abort_unless($details,404);
  return view('personal.contact',compact('record','type','message','details'));
 }
 public function prepare(Request $r,string $type,int $id,PersonalExperience $service,OpportunityContact $contact){
  $p=$r->validate(['channel'=>'required|in:email,whatsapp,phone','message'=>'required|string|max:5000']);$record=$service->listing($type,$id);
  if(!app(\App\Services\SwiftKudiPass::class)->mayReach($r->user(),$type,$id))return redirect()->route('personal.contact',[$type,$id]);
  abort_unless(app(DiscoveryFeed::class)->eligible($record,app(DiscoveryFeed::class)->country($r)),403);
  $link=$contact->link($record,$p['channel'],$p['message']);abort_unless($link,422,'This contact channel is unavailable.');
  DB::table('contact_attempts')->insert(['user_id'=>$r->user()->id,'listing_type'=>$type,'listing_id'=>$id,'channel'=>$p['channel'],'outcome'=>'prepared','message'=>$p['message'],'created_at'=>now(),'updated_at'=>now()]);
  // Render an explicit user-controlled link, never auto-send or redirect to an arbitrary scheme.
  return view('personal.contact-ready',compact('link','record','p'));
 }
 public function outcome(Request $r,int $id){
  $p=$r->validate(['outcome'=>'required|in:prepared,sent,replied,interview,hired,completed,no_reply,closed','remind_at'=>'nullable|date|after:now|before:'.now()->addMonths(3)->toDateTimeString()]);
  $row=DB::table('contact_attempts')->where('id',$id)->where('user_id',$r->user()->id)->first();abort_unless($row,404);
  DB::table('contact_attempts')->where('id',$id)->update($p+['reminded_at'=>null,'updated_at'=>now()]);return back()->with('success','Progress updated. Outcomes are recorded by you.');
 }
}
