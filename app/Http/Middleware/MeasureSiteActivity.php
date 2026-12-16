<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Log,Schema};
class MeasureSiteActivity {
 public function handle(Request $request,Closure $next){
  $start=microtime(true);$response=$next($request);
  $route=$request->route()?->getName();
  // Never collect private URLs, query strings, search terms, IP addresses or admin browsing.
  if($request->header('DNT')==='1' || $request->header('Sec-GPC')==='1' || !$route || $request->user()?->is_admin || str_starts_with($request->path(),'admin') || !$request->isMethod('GET') || !$request->acceptsHtml() || preg_match('/bot|crawl|spider|headless|preview/i',$request->userAgent() ?: ''))return $response;
  $prefix=explode('.',$route)[0];
  $features=['personal'=>'personal-discovery','assistance'=>'assistance','matching'=>'matching','home'=>'home','gigs'=>'gigs','jobs'=>'jobs','professionals'=>'professionals','artisans'=>'artisans','freelancers'=>'talent','professional-services'=>'services','digital-products'=>'digital-products','physical-products'=>'physical-products','tasks'=>'tasks','opportunities'=>'opportunities','growth'=>'growth','dashboard'=>'dashboard','onboarding'=>'onboarding','register'=>'registration','login'=>'login','my-work'=>'workroom','contracts'=>'workroom'];
  if(!isset($features[$prefix]))return $response;
  try {
   if(!Schema::hasTable('site_activity_events'))return $response;
   $country=$request->session()->get('discovery_country',$request->user()?->discovery_country);
   $host=parse_url((string)$request->headers->get('referer'),PHP_URL_HOST);
   // Real visitor: signed in, or this browser already pinged /a/seen. Others stay unconfirmed (bots) until the ping.
   $human=$request->user() || $request->session()->get('activity_human');
   if($host===$request->getHost())$host=null;
   DB::table('site_activity_events')->insert(['visitor_hash'=>hash_hmac('sha256',$request->session()->getId(),config('app.key')),'user_id'=>$request->user()?->id,'route_name'=>mb_substr($route,0,120),'feature'=>$features[$prefix],'country_code'=>preg_match('/^[A-Z]{2}$/',(string)$country)?$country:null,'referrer_host'=>$host?mb_substr($host,0,255):null,'device'=>preg_match('/mobile|android|iphone/i',$request->userAgent() ?: '')?'mobile':'desktop','status_code'=>$response->getStatusCode(),'is_human'=>$human?true:null,'duration_ms'=>(int)min(4294967295,(microtime(true)-$start)*1000),'created_at'=>now()]);
   if(!$human)$this->askForPing($response,$request);
   if($request->user() && (!$request->user()->last_activity_at || $request->user()->last_activity_at->lt(now()->subMinutes(5))))DB::table('users')->where('id',$request->user()->id)->update(['last_activity_at'=>now()]);
  }catch(\Throwable $e){Log::warning('Activity measurement unavailable',['type'=>get_class($e)]);}
  return $response;
 }

 /** Adds a tiny script: the first tap, scroll, key or mouse move tells the server a person is here. */
 private function askForPing($response,Request $request):void{
  $type=(string)$response->headers->get('Content-Type');
  if($response->getStatusCode()!==200 || ($type!=='' && !str_contains($type,'text/html')) || !method_exists($response,'getContent'))return;
  $html=$response->getContent();$at=is_string($html)?strripos($html,'</body>'):false;
  if($at===false)return;
  $script='<script>(function(){var d=0,e=["pointerdown","pointermove","scroll","keydown","touchstart"];function p(){if(d)return;d=1;e.forEach(function(n){removeEventListener(n,p,true)});try{var f=new FormData();f.append("_token",'.json_encode(csrf_token()).');fetch('.json_encode(route('activity.seen',[],false)).',{method:"POST",body:f,credentials:"same-origin",keepalive:true})}catch(x){}}e.forEach(function(n){addEventListener(n,p,{capture:true,passive:true})})})();</script>';
  $response->setContent(substr($html,0,$at).$script.substr($html,$at));
 }
}
