<?php
$uid=function_exists('posix_geteuid')?posix_geteuid():(preg_match('/^Uid:\s+\d+\s+(\d+)/m',(string)@file_get_contents('/proc/self/status'),$m)?(int)$m[1]:null);
if(PHP_SAPI!=='cli'||$uid===null||$uid===0)exit(1);
chdir(dirname(__DIR__));require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!App\Services\PlatformFeePayments::only()||!Illuminate\Support\Facades\Schema::hasTable('platform_fee_purchases'))throw new RuntimeException('Fee-only schema/config missing');
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);$admin=App\Models\User::where('is_admin',true)->firstOrFail();
foreach(['/platform-fees','/how-payments-work','/wallet'] as $path){
 Illuminate\Support\Facades\Auth::forgetGuards();Illuminate\Support\Facades\Auth::setUser($admin);
 $r=Illuminate\Http\Request::create('https://swiftkudi.com'.$path,'GET',[],[],[],['HTTP_USER_AGENT'=>'SwiftKudiHealthBot','HTTP_DNT'=>'1']);$r->setUserResolver(fn()=>$admin);$response=$kernel->handle($r);
 echo $path.' '.$response->getStatusCode().PHP_EOL;if($response->getStatusCode()!==200)exit(2);
 if($path==='/platform-fees'&&!str_contains($response->getContent(),'not a wallet deposit'))exit(3);
 $kernel->terminate($r,$response);
}
echo 'Fee-only read-only runtime checks passed.'.PHP_EOL;
