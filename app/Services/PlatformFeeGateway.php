<?php
namespace App\Services;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
final class PlatformFeeGateway {
 private function secret():string {
  $public=SystemSetting::get('paystack_public_key') ?: config('services.paystack.public_key');
  $dedicated=SystemSetting::getDecrypted('platform_fee_paystack_secret_key') ?: config('platform-fees.secret_key');
  if(!$dedicated && !hash_equals((string)config('platform-fees.public_key'),(string)$public))throw new \RuntimeException('Platform fee merchant is not configured');
  $secret=$dedicated ?: (SystemSetting::getDecrypted('paystack_secret_key') ?: config('services.paystack.secret_key'));
  if(!is_string($secret) || trim($secret)==='')throw new \RuntimeException('Platform fee checkout is not configured');
  return trim($secret);
 }
 public function initialize(object $purchase,object $user):string {
  $data=Http::timeout(20)->withToken($this->secret())->post('https://api.paystack.co/transaction/initialize',[
   'email'=>$user->email,'amount'=>$purchase->amount_minor,'currency'=>'NGN','reference'=>$purchase->reference,
   'callback_url'=>route('platform-fees.callback'),'metadata'=>['platform'=>'swiftkudi','purpose'=>'platform_fee','fee_key'=>$purchase->fee_key,'purchase_id'=>$purchase->id],
  ])->throw()->json();
  $url=$data['data']['authorization_url'] ?? '';if(($data['status'] ?? false)!==true || ($data['data']['reference'] ?? '')!==$purchase->reference || parse_url($url,PHP_URL_SCHEME)!=='https' || parse_url($url,PHP_URL_HOST)!=='checkout.paystack.com')throw new \RuntimeException('Invalid checkout response');
  return $url;
 }
 public function verify(string $reference):array {
  $data=Http::timeout(20)->withToken($this->secret())->get('https://api.paystack.co/transaction/verify/'.rawurlencode($reference))->throw()->json();
  if(($data['status'] ?? false)!==true)throw new \RuntimeException('Payment verification unavailable');return $data['data'] ?? [];
 }
 public function validSignature(string $body,?string $signature):bool {
  try{return is_string($signature) && hash_equals(hash_hmac('sha512',$body,$this->secret()),$signature);}catch(\Throwable $e){return false;}
 }
}
