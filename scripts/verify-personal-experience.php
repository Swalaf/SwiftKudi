<?php
// CLI runtime probe; deliberately performs no contacts, payments or member mutations.
$uid=function_exists('posix_geteuid')?posix_geteuid():(preg_match('/^Uid:\s+\d+\s+(\d+)/m',(string)@file_get_contents('/proc/self/status'),$uidMatch)?(int)$uidMatch[1]:null);
if(PHP_SAPI!=='cli' || $uid===null || $uid===0){fwrite(STDERR,"Run as the web runtime user.\n");exit(1);}
chdir(dirname(__DIR__));require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach(['discovery_profiles','application_profiles','discovery_feedback','contact_attempts','assistance_requests','assistance_events'] as $table)if(!Illuminate\Support\Facades\Schema::hasTable($table))throw new RuntimeException('Missing table '.$table);
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);$admin=App\Models\User::where('is_admin',true)->firstOrFail();
foreach([[null,'/for-you'],[null,'/for-you?country=NG'],[$admin,'/application-desk'],[$admin,'/admin/assistance'],[$admin,'/admin/control/sources']] as [$user,$path]){
 Illuminate\Support\Facades\Auth::forgetGuards();if($user)Illuminate\Support\Facades\Auth::setUser($user);
 $r=Illuminate\Http\Request::create('https://swiftkudi.com'.$path,'GET',[],[],[],['HTTP_USER_AGENT'=>'SwiftKudiHealthBot','HTTP_DNT'=>'1']);$r->setUserResolver(fn()=>$user);$response=$kernel->handle($r);
 echo $path.' '.$response->getStatusCode().PHP_EOL;if($response->getStatusCode()!==200)exit(2);
 if(str_starts_with($path,'/for-you') && !str_contains($response->getContent(),'css/personal.css?v='))exit(3);
 $kernel->terminate($r,$response);
}
echo 'Personal experience runtime checks passed. Members: '.App\Models\User::count().PHP_EOL;
