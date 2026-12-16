<?php
namespace App\Http\Controllers;
use App\Models\{Wallet,WalletLedger,Transaction};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class AssistanceController extends Controller {
 public const KINDS=['hiring'=>'Hiring shortlist','application'=>'Application review'];
 public static function quoteVersion($q):string{return hash('sha256',json_encode([(string)$q->quote_amount,$q->deliverables,$q->due_at]));}
 public function __construct(){$this->middleware('auth');$this->middleware('admin')->only(['admin','update']);}
 public function store(Request $r){
  $p=$r->validate(['kind'=>'required|in:hiring,application','brief'=>'required|string|min:30|max:5000']);
  if(DB::table('assistance_requests')->where('user_id',$r->user()->id)->where('kind',$p['kind'])->whereIn('status',['requested','quoted','paid'])->exists())return back()->withErrors(['brief'=>'You already have an open request of this type. Track it below.']);
  DB::transaction(function()use($r,$p){$id=DB::table('assistance_requests')->insertGetId($p+['user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);$this->event($id,$r->user()->id,'requested');});
  return back()->with('success','Request received. No payment taken. An admin will confirm scope, price and delivery date.');
 }
 private function event(int $id,int $user,string $action,?string $note=null):void{DB::table('assistance_events')->insert(['assistance_request_id'=>$id,'user_id'=>$user,'action'=>$action,'note'=>$note,'created_at'=>now(),'updated_at'=>now()]);}
 public function accept(Request $r,int $id){
  $r->validate(['confirm'=>'accepted','quote_version'=>'required|string']);
  DB::transaction(function()use($r,$id){
   $q=DB::table('assistance_requests')->where('id',$id)->where('user_id',$r->user()->id)->lockForUpdate()->first();abort_unless($q,404);
   if(in_array($q->status,['paid','delivered','refunded'],true))return;
   abort_unless($q->status==='quoted' && (float)$q->quote_amount>0 && $q->due_at && now()->lt($q->due_at),422,'This quote is no longer available.');
   if(!hash_equals(self::quoteVersion($q),$r->quote_version))throw ValidationException::withMessages(['quote'=>'The quote changed. Review the new scope and price before accepting.']);
   $w=Wallet::where('user_id',$r->user()->id)->lockForUpdate()->first();
   if(!$w || ($w->currency ?: 'NGN')!=='NGN' || (float)$w->withdrawable_balance<(float)$q->quote_amount)throw ValidationException::withMessages(['wallet'=>'Add sufficient NGN available balance to your wallet first. Promotional credit is not used.']);
   $before=(float)$w->withdrawable_balance;$amount=(float)$q->quote_amount;$w->withdrawable_balance=$before-$amount;$w->total_spent+=$amount;$w->save();
   WalletLedger::createEntry($w,'fee',-$amount,$before,$w->withdrawable_balance,$w->promo_credit_balance,$w->promo_credit_balance,'Optional assistance #'.$id,'assistance_request',$id,[]);
   Transaction::create(['user_id'=>$r->user()->id,'wallet_id'=>$w->id,'type'=>'fee','amount'=>$amount,'currency'=>'NGN','status'=>'completed','payment_method'=>'wallet','reference'=>'ASSIST-'.$id,'description'=>'Optional '.self::KINDS[$q->kind],'metadata'=>['assistance_request_id'=>$id]]);
   DB::table('assistance_requests')->where('id',$id)->update(['status'=>'paid','paid_at'=>now(),'updated_at'=>now()]);$this->event($id,$r->user()->id,'paid');
  });return back()->with('success','Request accepted. View its current status and agreed delivery date below.');
 }
 public function cancel(Request $r,int $id){
  DB::transaction(function()use($r,$id){$q=DB::table('assistance_requests')->where('id',$id)->where('user_id',$r->user()->id)->lockForUpdate()->first();abort_unless($q,404);abort_unless(in_array($q->status,['requested','quoted','paid','cancelled','refunded']),422,'Contact support about a delivered service.');if(in_array($q->status,['cancelled','refunded']))return;$this->cancelOrRefund($q,$r->user()->id);});return back()->with('success','Request cancelled. Any undelivered paid request was refunded to your wallet.');
 }
 private function cancelOrRefund($q,int $actor):void {
  $status='cancelled';if($q->paid_at && !$q->refunded_at){
   $w=Wallet::where('user_id',$q->user_id)->lockForUpdate()->firstOrFail();$before=(float)$w->withdrawable_balance;$amount=(float)$q->quote_amount;$w->withdrawable_balance=$before+$amount;$w->total_spent=max(0,(float)$w->total_spent-$amount);$w->save();
   WalletLedger::createEntry($w,'refund',$amount,$before,$w->withdrawable_balance,$w->promo_credit_balance,$w->promo_credit_balance,'Assistance refund #'.$q->id,'assistance_request',$q->id,[]);
   Transaction::create(['user_id'=>$q->user_id,'wallet_id'=>$w->id,'type'=>'refund','amount'=>$amount,'currency'=>'NGN','status'=>'completed','payment_method'=>'wallet','reference'=>'ASSIST-REFUND-'.$q->id,'description'=>'Assistance refund','metadata'=>['assistance_request_id'=>$q->id]]);$status='refunded';
  }
  DB::table('assistance_requests')->where('id',$q->id)->update(['status'=>$status,'refunded_at'=>$status==='refunded'?now():null,'updated_at'=>now()]);$this->event($q->id,$actor,$status);
 }
 public function admin(){
  $requests=DB::table('assistance_requests')->join('users','users.id','=','assistance_requests.user_id')->select('assistance_requests.*','users.name')->latest('assistance_requests.id')->paginate(20);
  $metrics=['prepared'=>DB::table('contact_attempts')->count(),'replies'=>DB::table('contact_attempts')->whereIn('outcome',['replied','interview','hired','completed'])->count(),'reports'=>DB::table('discovery_feedback')->where('action','report')->count(),'paid'=>DB::table('assistance_requests')->whereNotNull('paid_at')->sum('quote_amount'),'refunds'=>DB::table('assistance_requests')->whereNotNull('refunded_at')->sum('quote_amount')];
  $reports=DB::table('discovery_feedback')->where('action','report')->latest()->limit(30)->get();
  return view('admin.control.assistance',compact('requests','metrics','reports'));
 }
 public function update(Request $r,int $id){
  $p=$r->validate(['action'=>'required|in:quote,deliver,cancel','quote_amount'=>'required_if:action,quote|nullable|numeric|min:1|max:1000000','deliverables'=>'required_if:action,quote|nullable|string|min:20|max:5000','due_at'=>'required_if:action,quote|nullable|date|after:now','delivery'=>'required_if:action,deliver|nullable|string|min:20|max:10000']);
  DB::transaction(function()use($r,$id,$p){$q=DB::table('assistance_requests')->where('id',$id)->lockForUpdate()->first();abort_unless($q,404);
   if($p['action']==='quote'){abort_unless(in_array($q->status,['requested','quoted']),422);DB::table('assistance_requests')->where('id',$id)->update(['status'=>'quoted','quote_amount'=>$p['quote_amount'],'deliverables'=>$p['deliverables'],'due_at'=>$p['due_at'],'reviewed_by'=>$r->user()->id,'updated_at'=>now()]);}
   elseif($p['action']==='deliver'){abort_unless($q->status==='paid',422);DB::table('assistance_requests')->where('id',$id)->update(['status'=>'delivered','delivery'=>$p['delivery'],'updated_at'=>now()]);}
   else {abort_unless(in_array($q->status,['requested','quoted','paid','delivered']),422);$this->cancelOrRefund($q,$r->user()->id);}
   if($p['action']!=='cancel')$this->event($id,$r->user()->id,$p['action'],$p['delivery'] ?? $p['deliverables'] ?? null);
  });return back()->with('success','Request updated. Changes are recorded in the assistance audit trail.');
 }
}
