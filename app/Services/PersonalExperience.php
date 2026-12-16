<?php
namespace App\Services;
use App\Models\{Job,ProfessionalService,DigitalProduct};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PersonalExperience {
 public const MODELS=['job'=>Job::class,'service'=>ProfessionalService::class,'product'=>DigitalProduct::class];
 public function preferences(Request $r):array {
  $p=$r->session()->get('matching.preferences');
  if(!is_array($p) && $r->user()){$raw=DB::table('discovery_profiles')->where('user_id',$r->user()->id)->value('preferences');$p=$raw?json_decode($raw,true):[];}
  if(empty($p) && $r->user()?->freelancerProfile){$profile=$r->user()->freelancerProfile;$p=['skills'=>implode(', ',array_slice((array)$profile->skills,0,6))];if($profile->country_code)$p['country']=$profile->country_code;}
  return array_merge(['goal'=>'gigs','focus'=>'open','country'=>$r->session()->get('discovery_country',$r->user()?->discovery_country),'skills'=>'','experience'=>'any','work_mode'=>'any','min_pay'=>null,'max_price'=>null,'currency'=>'NGN','pay_period'=>'any','direct_only'=>false,'max_age'=>7,'offers'=>[],'alerts'=>false],is_array($p)?$p:[]);
 }
 public function save(Request $r,array $p):void {
  $r->session()->put('matching.preferences',$p);$r->session()->put('discovery_country',$p['country']);
  if($r->user())DB::table('discovery_profiles')->updateOrInsert(['user_id'=>$r->user()->id],['preferences'=>json_encode($p),'created_at'=>now(),'updated_at'=>now()]);
 }
 public function providerKey($record):?string {
  $name=trim(mb_strtolower((string)($record->external_provider_name ?: '')));
  return $name!==''?hash('sha256',$name):($record->user_id?hash('sha256','member:'.$record->user_id):null);
 }
 public function listing(string $type,int $id){abort_unless(isset(self::MODELS[$type]),404);$record=self::MODELS[$type]::findOrFail($id);$active=$record instanceof DigitalProduct?$record->is_active:$record->status==='active';abort_unless($active,404);return $record;}
 public function blocked(?int $userId):array {
  if(!$userId)return ['records'=>[],'providers'=>[]];
  $rows=DB::table('discovery_feedback')->where('user_id',$userId)->whereIn('action',['irrelevant','hide_provider','applied'])->get();
  $nativeApplied=\App\Models\JobApplication::where('user_id',$userId)->pluck('job_id')->map(fn($id)=>'job:'.$id)->all();
  return ['records'=>array_merge($rows->map(fn($r)=>$r->listing_type.':'.$r->listing_id)->all(),$nativeApplied),'providers'=>$rows->where('action','hide_provider')->pluck('provider_key')->filter()->all()];
 }
 public function allows($r,array $p,array $blocked):bool {
  $type=$r instanceof Job?'job':($r instanceof DigitalProduct?'product':'service');
  if(in_array($type.':'.$r->id,$blocked['records'],true) || in_array($this->providerKey($r),$blocked['providers'],true))return false;
  $role=$r->title.' '.($r->category?->name ?? '').' '.implode(' ',(array)($r->source_metadata['skills'] ?? []));
  $skills=array_filter(array_map('trim',explode(',',(string)($p['skills'] ?? ''))));
  if($skills && !collect($skills)->contains(fn($skill)=>preg_match('~(?<![\pL\pN])'.preg_quote($skill,'~').'(?![\pL\pN])~iu',$role)===1))return false;
  if(($p['direct_only'] ?? false) && $r->is_external && !app(OpportunityContact::class)->details($r))return false;
  if(($p['work_mode'] ?? 'any')==='remote' && !in_array($r->delivery_mode,['remote','global']))return false;
  if(($p['work_mode'] ?? 'any')==='local' && $r->delivery_mode!=='local')return false;
  if(!($r instanceof Job) && !empty($p['max_price'])){
   $price=(float)($r instanceof DigitalProduct?$r->current_price:$r->price);
   if(strtoupper((string)$r->currency_code)!==$p['currency'] || ($price<=0 && !($r instanceof DigitalProduct && $r->is_free)) || $price>(float)$p['max_price'])return false;
  }
  if($r instanceof Job){
   if(($p['experience'] ?? 'any')!=='any' && $r->experience_level!==$p['experience'])return false;
   if(!empty($p['min_pay']) && !empty($p['pay_period']) && $p['pay_period']!=='any' && ($r->source_metadata['salary_period'] ?? '')!==$p['pay_period'])return false;
   if(!empty($p['min_pay']) && (strtoupper((string)$r->currency_code)!==$p['currency'] || (float)$r->budget_max<(float)$p['min_pay']))return false;
   $posted=$r->published_at ?: (!$r->is_external?$r->created_at:null);
   if(!empty($p['max_age']) && (!$posted || $posted->lt(now()->subDays((int)$p['max_age']))))return false;
   // Obvious advance-payment demands never belong in a recommended opportunity feed.
   if(preg_match('/(?:pay|deposit|send)\s+(?:a\s+)?(?:registration|application|recruitment|training|security)\s+(?:fee|deposit)|pay\s+to\s+(?:apply|start\s+work)/iu',strip_tags($r->description)))return false;
  }
  return true;
 }
}
