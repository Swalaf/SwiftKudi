<?php
namespace App\Http\Controllers;
use App\Services\Matchmaker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
class MatchingController extends Controller {
 private function preferences(Request $r):array {
  $p=$r->session()->get('matching.preferences',[]);
  if(!$p && $r->user() && Schema::hasTable('discovery_profiles')){$raw=DB::table('discovery_profiles')->where('user_id',$r->user()->id)->value('preferences');$p=$raw?json_decode($raw,true):[];}
  return is_array($p)?$p:[];
 }
 public function start(Request $r){$preferences=$this->preferences($r);if(in_array($r->query('goal'),['gigs','jobs','hire','shop'],true))$preferences['goal']=$r->query('goal');$preferences['country']=$preferences['country'] ?? $r->session()->get('discovery_country',$r->user()?->discovery_country);return view('matching.start',compact('preferences'));}
 public function store(Request $r){
  $p=$r->validate(['goal'=>'required|in:gigs,jobs,hire,shop','country'=>'required|in:'.implode(',',array_keys(config('marketplace.discovery_countries'))),'focus'=>'required|in:'.implode(',',array_keys(Matchmaker::FOCUS)),
   'keywords'=>'nullable|string|max:100','city'=>'nullable|string|max:100','provider_kind'=>'nullable|in:all,professional,artisan','product_kind'=>'nullable|in:all,digital,physical','offers'=>'nullable|array|max:3','offers.*'=>'in:professional,artisan,seller']);
  $p['keywords']=trim($p['keywords'] ?? '');$p['offers']=array_values(array_unique($p['offers'] ?? []));$r->session()->put('matching.preferences',$p);$r->session()->put('matching.dismissed',[]);$r->session()->put('discovery_country',$p['country']);
  return redirect()->route('matching.results');
 }
 public function results(Request $r,Matchmaker $maker){$preferences=$this->preferences($r);if(empty($preferences['goal']))return redirect()->route('matching.start');$matches=$maker->find($preferences);$paths=$maker->explorePaths($preferences,$matches);$next=$maker->nextMove($preferences,$matches->count());$dismissed=$r->session()->get('matching.dismissed',[]);$saved=$r->user()?\App\Models\JobBookmark::where('user_id',$r->user()->id)->pluck('job_id')->all():[];return view('matching.results',compact('preferences','matches','next','dismissed','saved','paths'));}
 public function explore(Request $r){$choice=$r->validate(['goal'=>'required|in:gigs,jobs,hire,shop']);$p=$this->preferences($r);if(empty($p['country']))return redirect()->route('matching.start',['goal'=>$choice['goal']]);$p=array_merge($p,['goal'=>$choice['goal'],'focus'=>$choice['goal']===$p['goal']?'open':$p['focus'],'keywords'=>'','provider_kind'=>'all','product_kind'=>'all']);$r->session()->put('matching.preferences',$p);$r->session()->put('matching.dismissed',[]);return redirect()->route('matching.results');}
 public function save(Request $r){$p=$this->preferences($r);abort_unless(!empty($p['goal']),422);DB::table('discovery_profiles')->updateOrInsert(['user_id'=>$r->user()->id],['preferences'=>json_encode($p),'created_at'=>now(),'updated_at'=>now()]);return back()->with('success','Your matching preferences are saved. Change them whenever your plans change.');}
 public function forget(Request $r){DB::table('discovery_profiles')->where('user_id',$r->user()->id)->delete();$r->session()->forget(['matching.preferences','matching.dismissed']);return redirect()->route('matching.start')->with('success','Saved matching preferences cleared. Your account and listings are unchanged.');}
 public function forgetApplication(Request $r){DB::table('application_profiles')->where('user_id',$r->user()->id)->delete();return back()->with('success','Reusable proposal note cleared. Submitted applications are unchanged.');}
 public function dismiss(Request $r){$r->validate(['suggestion'=>'required|in:next-move']);$r->session()->push('matching.dismissed',$r->suggestion);return back();}
}
