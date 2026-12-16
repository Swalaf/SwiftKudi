<?php
namespace App\Services;
use App\Models\{Job,ProfessionalService,DigitalProduct};
use Illuminate\Support\Collection;
class Matchmaker {
 public const FOCUS=[
  'open'=>['Open to ideas',''], 'design'=>['Design & creativity','design|illustrat|graphic|photograph|video|sound'],
  'writing'=>['Writing & languages','writ|copywrit|edit|translat|content'],
  'tech'=>['Technology','develop|engineer|software|coding|data|website|wordpress'],
  'marketing'=>['Marketing & business','market|sales|business|social media|advertis'],
  'support'=>['Customer support & admin','customer|support|assistant|admin|operations'],
  'ai'=>['AI & data work','\bai\b|artificial intelligence|annotat|data label|model eval|rlhf'],
  'local'=>['Local & hands-on services','repair|electric|plumb|tailor|beauty|hair|carpent|clean|mechanic'],
 ];
 public function find(array $p):Collection {
  $goal=$p['goal'];$country=$p['country'];$discovery=app(DiscoveryFeed::class);
  if($goal==='gigs' || $goal==='jobs'){$query=Job::active()->with('category');if($goal==='gigs')$query->gigListings();else $query->whereNotIn('id',Job::select('id')->gigListings());}
  elseif($goal==='hire'){$query=ProfessionalService::active()->with('category');if(($p['provider_kind'] ?? 'all')!=='all')$query->where('provider_kind',$p['provider_kind']);}
  else {$query=DigitalProduct::active();if(($p['product_kind'] ?? 'all')!=='all')$query->where('product_kind',$p['product_kind']);}
  $personal=app(PersonalExperience::class);$blocked=$personal->blocked($p['_user_id'] ?? null);
  $records=$query->orderByRaw("CASE WHEN listing_origin IN ('external','affiliate','partner') THEN 1 ELSE 0 END")->latest('id')->limit(1200)->get()->filter(function($r)use($p,$discovery,$country,$personal,$blocked){
   if(!$personal->allows($r,$p,$blocked))return false;
   if(!$discovery->eligible($r,$country))return false;
   $text=strip_tags($r->title.' '.$r->description);$pattern=self::FOCUS[$p['focus']][1];
   $focusText=$r->title.' '.($r->category?->name ?? '').' '.implode(' ',(array)($r->source_metadata['industry'] ?? [])).' '.implode(' ',(array)($r->source_metadata['skills'] ?? []));
   if($pattern && !preg_match('~'.$pattern.'~iu',$focusText))return false;
   $term=trim($p['keywords'] ?? '');if($term!=='' && mb_stripos($text,$term)===false)return false;
   if(!empty($p['city']) && $r->delivery_mode==='local' && mb_strtolower(trim((string)$r->city))!==mb_strtolower(trim($p['city'])))return false;
   return true;
  });
  return $records->sortByDesc(fn($r)=>$discovery->score($r,$country))->unique(fn($r)=>mb_strtolower($r->title).'|'.mb_strtolower((string)$r->external_provider_name))->take(6)->values()->map(function($r)use($p){
   $job=$r instanceof Job;$product=$r instanceof DigitalProduct;
   $reasons=[$r->country_code===$p['country']?'Listed in your country':($r->delivery_mode==='global'?'Worldwide availability stated':'Country coverage matches')];
   if(!empty($p['skills']))$reasons[]='Matches your selected skills';
   if(!empty($p['direct_only']))$reasons[]='Listing-supplied direct contact';
   if($p['focus']!=='open')$reasons[]='Matches '.mb_strtolower(self::FOCUS[$p['focus']][0]);
   if(!empty($p['keywords']))$reasons[]='Contains “'.$p['keywords'].'”';
   if($job && $r->published_at)$reasons[]='Posted '.$r->published_at->diffForHumans();
   $url=$job?route('jobs.show',$r->slug ?: $r->id):($product?route('digital-products.show',$r):route('professional-services.show',$r));
   return ['record'=>$r,'kind'=>$job?($p['goal']==='gigs'?'Freelance gig':'Employment job'):($product?ucfirst($r->product_kind).' product':ucfirst($r->provider_kind).' service'),'url'=>$url,'reasons'=>$reasons];
  });
 }
 public function explorePaths(array $p,Collection $exact):array {
  $paths=[];$seen=$exact->map(fn($m)=>get_class($m['record']).':'.$m['record']->id)->all();
  foreach(['gigs'=>'Freelance gigs','jobs'=>'Employment jobs','hire'=>'People who can help','shop'=>'Useful products'] as $goal=>$label){
   $criteria=array_merge($p,['goal'=>$goal,'focus'=>$goal===$p['goal']?'open':$p['focus'],'keywords'=>'','provider_kind'=>$goal==='hire'?($p['provider_kind']??'all'):'all','product_kind'=>$p['goal']==='shop'?($p['product_kind']??'all'):(in_array($p['goal'],['gigs','jobs'],true)?'digital':'all')]);
   $picks=$this->find($criteria)->reject(fn($m)=>in_array(get_class($m['record']).':'.$m['record']->id,$seen,true));
   if($picks->isEmpty())continue;
   $paths[]=['goal'=>$goal,'label'=>$label,'count'=>$picks->count(),'preview'=>$picks->first(),'broadened'=>$goal===$p['goal']];
  }return $paths;
 }
 public function nextMove(array $p,int $count):array {
  if(in_array('artisan',$p['offers'] ?? [],true))return ['title'=>'Your craft could be someone’s perfect find.','body'=>'Create an artisan profile so people can discover what you do. You can still look for gigs.','label'=>'Build my artisan profile','route'=>'professional-services.edit-profile','params'=>['provider_kind'=>'artisan']];
  if(in_array('seller',$p['offers'] ?? [],true) && !in_array('professional',$p['offers'] ?? [],true))return ['title'=>'Your next customer could start here.','body'=>'List your digital or physical products while continuing to find opportunities.','label'=>'Explore selling','route'=>'digital-products.create','params'=>[]];
  if(in_array('professional',$p['offers'] ?? [],true) || in_array($p['goal'],['gigs','jobs'],true))return ['title'=>$count?'Let opportunities find you, too.':'No close match today? Put your skills on the map.','body'=>'Build a professional profile for clients to discover. One account supports finding work and offering services.','label'=>'Create my professional profile','route'=>'professional-services.edit-profile','params'=>[]];
  if($p['goal']==='hire')return ['title'=>'Have a particular project in mind?','body'=>'Post a clear brief and let interested freelancers send proposals.','label'=>'Post my project','route'=>'gigs.create','params'=>[]];
  return ['title'=>'Have something useful to sell?','body'=>'Your account can also showcase your own digital or physical products.','label'=>'Explore selling','route'=>'digital-products.create','params'=>[]];
 }
}
