<?php
// CLI only: run as the web user. Never expose this script as an HTTP route.
$effectiveUid=function_exists('posix_geteuid')?posix_geteuid():(preg_match('/^Uid:\s+\d+\s+(\d+)/m',(string)@file_get_contents('/proc/self/status'),$uid)?(int)$uid[1]:null);
if (PHP_SAPI !== 'cli' || $effectiveUid === null || $effectiveUid === 0) {fwrite(STDERR,"Run runtime verification as the web user, never root.\n");exit(1);}
chdir(dirname(__DIR__));
foreach(['storage/framework/cache/data','storage/framework/views','storage/framework/sessions','bootstrap/cache'] as $dir){
 if(!is_dir($dir)||!is_writable($dir)){fwrite(STDERR,"Runtime directory is not writable: $dir\n");exit(2);}
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST);
 foreach($it as $file)if(!$file->isLink() && !$file->isWritable()){fwrite(STDERR,"Runtime entry is not writable: ".$file->getPathname()."\n");exit(2);}
}
require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$key='runtime-probe-'.bin2hex(random_bytes(8));$cache=Illuminate\Support\Facades\Cache::store();
try{$cache->put($key,'ok',30);if($cache->get($key)!=='ok')throw new RuntimeException('Cache roundtrip failed');$lock=$cache->lock($key.'-lock',10);if(!$lock->get())throw new RuntimeException('Cache locking failed');$lock->release();}finally{$cache->forget($key);}
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
$cases=[[null,'/'],[null,'/?country=NG'],[null,'/gigs?country=NG'],[null,'/jobs?country=NG'],[null,'/match']];
$admin=App\Models\User::where('is_admin',true)->firstOrFail();
foreach(['/admin','/admin/analytics','/admin/control/inventory','/admin/control/sources','/admin/users','/admin/settings','/admin/marketplace/features'] as $path)$cases[]=[$admin,$path];
foreach($cases as [$user,$path]){
 Illuminate\Support\Facades\Auth::forgetGuards();if($user)Illuminate\Support\Facades\Auth::setUser($user);
 $request=Illuminate\Http\Request::create('https://swiftkudi.com'.$path,'GET',[],[],[],['HTTP_USER_AGENT'=>'SwiftKudiHealthBot','HTTP_DNT'=>'1']);$request->setUserResolver(fn()=>$user);
 $response=$kernel->handle($request);echo ($user?'admin':'guest').' '.$path.' '.$response->getStatusCode().PHP_EOL;
 if($response->getStatusCode()!==200)exit(3);
 if($path==='/admin' && !str_contains($response->getContent(),'css/admin.css'))exit(4);
 $kernel->terminate($request,$response);
}
echo "Web-user cache, locks and route checks passed\n";
