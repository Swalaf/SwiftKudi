<?php
namespace App\Http\Controllers;
use App\Services\{PlatformFeeGateway,PlatformFeePayments};
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class PlatformFeeController extends Controller {
 public function index(Request $r,PlatformFeePayments $fees){return view('payments.platform-fees',['price'=>$fees->activationPrice(),'purchases'=>DB::table('platform_fee_purchases')->where('user_id',$r->user()->id)->latest()->limit(20)->get()]);}
 public function checkout(Request $r,PlatformFeePayments $fees,PlatformFeeGateway $gateway){
  $r->validate(['fee_key'=>'required|in:activation','confirm'=>'accepted']);
  if($r->user()->wallet?->is_activated)return back()->with('info','Your account is already activated.');
  $price=$fees->activationPrice();abort_unless($price>0 && $price<=100000000,422,'This fee is not currently available.');
  $p=DB::transaction(function()use($r,$price){User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
   $p=DB::table('platform_fee_purchases')->where('user_id',$r->user()->id)->where('fee_key','activation')->where('status','pending')->first();
   if($p)return $p;$id=DB::table('platform_fee_purchases')->insertGetId(['user_id'=>$r->user()->id,'fee_key'=>'activation','amount_minor'=>$price,'currency'=>'NGN','reference'=>'SKF_'.Str::uuid(),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);return DB::table('platform_fee_purchases')->find($id);
  });
  try{$url=$p->authorization_url ?: $gateway->initialize($p,$r->user());DB::table('platform_fee_purchases')->where('id',$p->id)->update(['authorization_url'=>$url,'updated_at'=>now()]);return redirect()->away($url);}
  catch(\Throwable $e){return back()->withErrors(['payment'=>'Platform checkout is not ready. No payment has been taken. Please try later.']);}
 }
 /** One-tap checkout for employer and provider fees (extra post, Business plan, Urgent, applicant contacts, Featured). */
 public function start(Request $r,\App\Services\PlatformFeeCheckout $checkout){
  $data=$r->validate(['fee_key'=>['required','regex:/^(post_credit|business|urgent:\d+|applicants:\d+|feature_state:\d+)$/'],'return'=>'nullable|string|max:2000']);
  abort_unless($checkout->price($r->user(),$data['fee_key']),404);
  $return=(string)($data['return'] ?? '');
  if($return!=='' && str_starts_with($return,url('/').'/'))$r->session()->put('fee_return',$return);
  try{return redirect()->away($checkout->start($r->user(),$data['fee_key']));}
  catch(\Throwable $e){report($e);return back()->with('error','Checkout is not available right now. No payment was taken; please try again shortly.');}
 }
 public function callback(Request $r,PlatformFeeGateway $gateway,PlatformFeePayments $fees){
  $ref=(string)$r->query('reference','');abort_unless(DB::table('platform_fee_purchases')->where('reference',$ref)->where('user_id',$r->user()->id)->exists(),404);
  try{$ok=$fees->settle($ref,$gateway->verify($ref));}catch(\Throwable $e){$ok=false;}
  if(!$ok)return redirect()->route('platform-fees.index')->with('error','Payment is not confirmed yet. Do not pay again; we re-check pending payments every few minutes.');
  [$url,$message]=$this->destination((string)DB::table('platform_fee_purchases')->where('reference',$ref)->value('fee_key'),$r->user()->id);
  return redirect()->to($url)->with('success',$message);
 }

 /** Where to send the member after a verified fee, and what to tell them. */
 private function destination(string $feeKey,int $userId):array {
  $parts=explode(':',$feeKey);$back=session()->pull('fee_return');
  if(in_array($parts[0],['pass','pass_week'],true)){$until=optional(User::find($userId)?->pass_expires_at)->format('j M');
   return [session()->pull('pass_return') ?: $back ?: route('pass.show'),'Unlocked'.($until?' until '.$until:'').'. Go ahead: applications and new conversations are unlimited.'];}
  if($employer=\App\Services\EmployerEarnings::destination(User::findOrFail($userId),$parts))return [$back ?: $employer[0],$employer[1]];
  if($parts[0]==='verify_employer')return [route('verified.show'),'Payment received. We\'ll review your business documents, usually within 2 working days.'];
  if($parts[0]==='verify')return [route('verified.show'),'Payment received. We\'ll review your documents, usually within 2 working days.'];
  if($parts[0]==='boost')return [route('boost.index'),'Payment received. Your listing is now boosted and marked Featured.'];
  if($parts[0]==='hire'){$contract=\App\Models\Contract::where('job_application_id',(int)($parts[1] ?? 0))->where('client_id',$userId)->first();
   if($contract)return [route('contracts.show',$contract),'Hiring fee paid. Your contract workroom is ready; agree payment with the freelancer directly.'];}
  return [route('platform-fees.index'),'Your SwiftKudi fee is paid. Thank you.'];
 }
 public function webhook(Request $r,PlatformFeeGateway $gateway,PlatformFeePayments $fees){
  abort_unless($gateway->validSignature($r->getContent(),$r->header('x-paystack-signature')),401);
  if($r->input('event')!=='charge.success')return response()->json(['received'=>true]);
  $ref=(string)$r->input('data.reference','');if(!DB::table('platform_fee_purchases')->where('reference',$ref)->exists())return response()->json(['received'=>true]);
  try{$ok=$fees->settle($ref,$gateway->verify($ref));}catch(\Throwable $e){return response()->json(['retry'=>true],503);}
  return response()->json(['received'=>$ok],$ok?200:422);
 }
}
