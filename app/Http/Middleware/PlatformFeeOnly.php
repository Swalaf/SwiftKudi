<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Services\PlatformFeePayments;
final class PlatformFeeOnly {
 public function handle(Request $r,Closure $next){
  if(!PlatformFeePayments::only())return $next($r);
  $route=$r->route()?->getName() ?? '';
  $direct=['digital-products.purchase'=>['product','product'],'professional-services.order'=>['service','service'],'growth.order'=>['growth','listing']];
  if(isset($direct[$route])){[$kind,$param]=$direct[$route];$id=$r->route($param) ?? $r->route('id');$id=is_object($id)?$id->id:$id;return redirect()->route('direct-deal',['kind'=>$kind,'id'=>$id]);}
  $blocked=['payment.initialize','wallet.deposit','wallet.process-deposit','wallet.add-promo','wallet.activate','wallet.activate.process',
   'digital-products.purchase.resume','professional-services.checkout.resume','growth.checkout.resume',
   'contracts.milestones.fund','tasks.create.store','tasks.create.pay','tasks.create.resume','personal.assistance.accept','assistance.accept'];
  if(in_array($route,$blocked,true) || (str_starts_with($route,'onboarding.') && str_ends_with($route,'.unlock'))){
   if($r->expectsJson())return response()->json(['message'=>'You now pay providers directly. SwiftKudi only charges for its own services.','fees_url'=>route('platform-fees.index')],409);
   return redirect()->route('platform-fees.index')->with('info','You now pay freelancers, artisans and sellers directly. Here is what SwiftKudi itself charges for.');
  }
  return $next($r);
 }
}
