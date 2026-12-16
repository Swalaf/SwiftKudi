<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema};
use App\Services\{PlatformFeeGateway,PlatformFeePayments};
final class VerifyPlatformFees extends Command {
 protected $signature='payments:verify-platform-fees';
 protected $description='Verify pending SwiftKudi fee receipts without collecting customer or seller funds';
 public function handle(PlatformFeeGateway $gateway,PlatformFeePayments $fees):int {
  if(!PlatformFeePayments::only() || !Schema::hasTable('platform_fee_purchases'))return 0;
  $count=0;$errors=0;
  $pending=DB::table('platform_fee_purchases')->where('status','pending')->where('updated_at','<',now()->subMinutes(5))->where('created_at','>',now()->subDays(30))->oldest('updated_at')->limit(50)->get();
  foreach($pending as $p){try{if($fees->settle($p->reference,$gateway->verify($p->reference)))$count++;}catch(\Throwable $e){$errors++;}DB::table('platform_fee_purchases')->where('id',$p->id)->where('status','pending')->update(['updated_at'=>now()]);}
  $this->line('Verified receipts: '.$count.'; retries deferred: '.$errors);return $errors?1:0;
 }
}
