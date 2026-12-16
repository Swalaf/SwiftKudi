<?php
namespace App\Console\Commands;
use App\Models\User;
use App\Services\EmailDelivery;
use App\Services\Matchmaker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Cache};
class SendPersonalMatches extends Command {
 protected $signature='discovery:send-personal-matches';
 protected $description='Send opted-in matching shortlists and explicitly requested contact reminders';
 public function handle(){
  $sent=0;
  DB::table('discovery_profiles')->orderBy('id')->chunkById(100,function($rows)use(&$sent){foreach($rows as $row){
   $p=json_decode($row->preferences,true);if(!is_array($p) || empty($p['alerts']) || empty($p['country']))continue;
   $user=User::find($row->user_id);if(!$user || !$user->email_verified_at)continue;
   $lock=Cache::lock('personal-digest:'.$user->id,120);if(!$lock->get())continue;
   try{
    $last=$p['_last_digest'] ?? null;if($last && \Carbon\Carbon::parse($last)->gt(now()->subDay()))continue;
    $matches=app(Matchmaker::class)->find($p+['_user_id'=>$user->id]);if($matches->isEmpty())continue;
    $fingerprint=hash('sha256',json_encode($matches->map(fn($m)=>get_class($m['record']).':'.$m['record']->id)->all()));if(($p['_digest_fingerprint'] ?? '')===$fingerprint)continue;
    $text="Your latest SwiftKudi shortlist\n\n";foreach($matches as $m)$text.=$m['record']->title."\n".$m['url']."\n\n";
    $text.="Review current eligibility and requirements before applying. No hiring guarantee.\n\nChange preferences or turn off these emails: ".route('personal.index');
    // Opted-in alerts are optional email: logged, capped and one-click unsubscribable.
    $status=app(EmailDelivery::class)->send($user,$user->email,'Your SwiftKudi matches',nl2br(e($text)),['category'=>'jobs','campaign'=>'personal_matches','optional'=>true,'dedupe_key'=>'matches:'.$user->id.':'.$fingerprint,'text'=>$text]);
    if(!in_array($status,['sent','logged','retrying'],true))continue;
    // Preserve concurrent preference changes; do not write the stale whole profile.
    DB::transaction(function()use($row,$fingerprint){$fresh=DB::table('discovery_profiles')->where('id',$row->id)->lockForUpdate()->first();if(!$fresh)return;$prefs=json_decode($fresh->preferences,true);$prefs['_last_digest']=now()->toIso8601String();$prefs['_digest_fingerprint']=$fingerprint;DB::table('discovery_profiles')->where('id',$row->id)->update(['preferences'=>json_encode($prefs),'updated_at'=>now()]);});$sent++;
   }catch(\Throwable $e){report($e);}finally{$lock->release();}
  }});
  DB::table('contact_attempts')->whereNotNull('remind_at')->whereNull('reminded_at')->where('remind_at','<=',now())->whereNotIn('outcome',['closed','completed','hired'])->orderBy('id')->chunkById(100,function($rows){foreach($rows as $row){
   $user=User::find($row->user_id);if(!$user || !$user->email_verified_at)continue;
   $lock=Cache::lock('personal-reminder:'.$row->id,120);if(!$lock->get())continue;
   try{if(DB::table('contact_attempts')->where('id',$row->id)->value('reminded_at'))continue;$text="You asked for a reminder to review your SwiftKudi conversation.\n\n".route('personal.desk')."\n\nUpdate or clear reminders from your application desk.";$status=app(EmailDelivery::class)->send($user,$user->email,'Your requested SwiftKudi follow-up',nl2br(e($text)),['category'=>'system','campaign'=>'contact_reminder','dedupe_key'=>'contact-reminder:'.$row->id,'text'=>$text]);if(!in_array($status,['sent','logged','retrying'],true))continue;DB::table('contact_attempts')->where('id',$row->id)->update(['reminded_at'=>now()]);}catch(\Throwable $e){report($e);}finally{$lock->release();}
  }});
  $this->info($sent.' matching shortlists sent.');return 0;
 }
}
