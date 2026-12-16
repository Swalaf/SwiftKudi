<?php
namespace App\Services;
use App\Models\{User,Wallet,SystemSetting,ActivationLog,ExpenseLog};
use App\Services\EmployerEarnings;
use Illuminate\Support\Facades\DB;
final class PlatformFeePayments {
 public static function only():bool{return (bool)config('platform-fees.only',true);}
 public function activationPrice():int{return (int)round(SystemSetting::getActivationFee()*100);}
 public function settle(string $reference,array $data):bool {
  return DB::transaction(function()use($reference,$data){
   $p=DB::table('platform_fee_purchases')->where('reference',$reference)->lockForUpdate()->first();if(!$p)return false;
   if($p->status==='paid')return true;
   if(($data['status'] ?? '')!=='success' || ($data['reference'] ?? '')!==$reference || ($data['currency'] ?? '')!==$p->currency
    || !is_int($data['amount'] ?? null) || $data['amount']!==(int)$p->amount_minor || empty($data['id']))return false;
   $integration=$data['integration'] ?? null;
   if(is_array($integration))$integration=$integration['id'] ?? null;
   if($integration!==null && (string)$integration!==(string)config('platform-fees.merchant_id'))return false;
   if(app()->environment('production') && ($data['domain'] ?? '')!=='live')return false;
   $u=User::whereKey($p->user_id)->lockForUpdate()->firstOrFail();
   // Entitlement only: the fee is SwiftKudi revenue; no customer wallet is credited and no seller is paid.
   if(!$this->grant($u,$p))return false;
   if(is_int($data['fees'] ?? null) && $data['fees']>=0 && $data['fees']<=$data['amount']){ExpenseLog::create(['expense_type'=>'gateway_fee','description'=>'Paystack charge for '.$reference,'amount'=>$data['fees']/100,'currency'=>'NGN','payment_gateway'=>'paystack','expense_date'=>now(),'status'=>'approved','notes'=>'Verified provider transaction '.(string)$data['id']]);}
   DB::table('platform_fee_purchases')->where('id',$p->id)->update(['status'=>'paid','provider_transaction_id'=>(string)$data['id'],'paid_at'=>now(),'updated_at'=>now()]);
   // A referral reward is paid out of this fee (SwiftKudi's own money), once per invited member.
   rescue(fn()=>app(ReferralRewards::class)->rewardForFee($u,$p->amount_minor/100,'platform_fee:'.$p->fee_key),null,true);
   return true;
  });
 }

 /** Give the member what they paid for. */
 private function grant(User $u,object $p):bool {
  $parts=explode(':',$p->fee_key);
  switch($parts[0]){
   case 'activation':
    $w=Wallet::firstOrCreate(['user_id'=>$u->id]);$w->forceFill(['is_activated'=>true,'activated_at'=>$w->activated_at ?: now()])->save();
    ActivationLog::create(['user_id'=>$u->id,'activation_fee'=>$p->amount_minor/100,'referral_bonus'=>0,'platform_revenue'=>$p->amount_minor/100,'payment_method'=>'paystack','payment_gateway'=>'paystack','reference'=>$p->reference,'status'=>'completed','activation_type'=>'normal','activated_at'=>now()]);
    return true;
   case 'pass':
    app(SwiftKudiPass::class)->extend($u,app(SwiftKudiPass::class)->days());
    return true;
   case 'pass_week':
    app(SwiftKudiPass::class)->extend($u,app(SwiftKudiPass::class)->weekDays());
    return true;
   case 'verify':
    // Paid: the documents now wait for a human review in Admin > Verifications.
    $verification=DB::table('user_verifications')->where('id',(int)($parts[1] ?? 0))->where('user_id',$u->id)->where('kind','person');
    if(!$verification->exists())return false;
    (clone $verification)->where('status','submitted')->update(['status'=>'pending','updated_at'=>now()]);
    return true;
   case 'verify_employer':
    // Paid: the business documents wait for a human review in Admin > Verifications.
    $verification=DB::table('user_verifications')->where('id',(int)($parts[1] ?? 0))->where('user_id',$u->id)->where('kind','employer');
    if(!$verification->exists())return false;
    (clone $verification)->where('status','submitted')->update(['status'=>'pending','updated_at'=>now()]);
    return true;
   case 'post_credit': case 'business': case 'urgent': case 'applicants': case 'feature_state':
    return EmployerEarnings::grant($u,$parts);
   case 'boost':
    if(count($parts)!==4)return false;
    [, $packageId, $type, $targetId]=$parts;
    $package=\App\Models\BoostPackage::find((int)$packageId);
    $target=\App\Http\Controllers\BoostController::ownedTarget($type,(int)$targetId,$u->id);
    if(!$package || !$target)return false;
    \App\Models\UserBoost::create(['user_id'=>$u->id,'package_id'=>$package->id,'target_type'=>$type,'target_id'=>$target->id,'started_at'=>now(),'expires_at'=>now()->addDays($package->duration_days),'is_active'=>true]);
    \App\Http\Controllers\BoostController::setFeatured($type,$target->id,true);
    return true;
   case 'hire':
    $application=\App\Models\JobApplication::with('job')->find((int)($parts[1] ?? 0));
    if(!$application || !$application->job || (int)$application->job->user_id!==(int)$u->id)return false;
    app(\App\Services\GigHiring::class)->hire($application);
    return true;
  }
  return false;
 }
}
