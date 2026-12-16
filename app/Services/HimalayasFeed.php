<?php
namespace App\Services;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
/** Public API integration: display on SwiftKudi only, preserve attribution/applicationLink, no onward syndication. */
class HimalayasFeed {
 public function fetch(array $source):array {
  $rows=[];$seen=[];
  for($page=1;$page<=($source['max_pages'] ?? 4);$page++){
   $r=Http::acceptJson()->withHeaders(['User-Agent'=>'SwiftKudiOpportunityBot/1.0 (+https://swiftkudi.com)'])->withOptions(['allow_redirects'=>false])->timeout(30)->get('https://himalayas.app/jobs/api/search',array_merge($source['query'] ?? [],['page'=>$page]));
   if(!$r->successful())throw new RuntimeException('Himalayas returned HTTP '.$r->status().'; wait for the next daily pass.');
   if(strlen($r->body())>5_000_000)throw new RuntimeException('Himalayas response exceeds size limit.');
   $jobs=$r->json('jobs');if(!is_array($jobs))throw new RuntimeException('Unexpected Himalayas response.');if(!$jobs)break;
   foreach($jobs as $job){$id=$job['guid'] ?? '';if(!$id || isset($seen[$id]))continue;$seen[$id]=true;$row=$this->map($job);if($row)$rows[]=$row;}
  }return $rows;
 }
 public function map(array $job):?array {
  $link=$job['applicationLink'] ?? '';
  if(parse_url($link,PHP_URL_SCHEME)!=='https' || parse_url($link,PHP_URL_HOST)!=='himalayas.app')return null;
  // API documentation defines an empty location list as worldwide. Timezones still constrain it.
  if(!array_key_exists('locationRestrictions',$job) || !array_key_exists('timezoneRestrictions',$job))return null;
  $locations=(array)$job['locationRestrictions'];$offsets=(array)$job['timezoneRestrictions'];$countries=[];
  foreach($locations as $location){$code=$this->country((string)$location);if(!$code)return null;$countries[]=$code;}
  $allOffsets=count(array_unique($offsets))>=30 || !$offsets;
  $global=!$countries && $allOffsets;
  if(!$allOffsets){
   $candidates=$countries ?: array_keys(config('marketplace.discovery_countries'));
   $countries=array_values(array_filter($candidates,fn($code)=>$this->timezoneAllowed($code,$offsets)));
   if(!$countries)return null;
  }
  $description=trim(html_entity_decode(strip_tags(preg_replace('~</(?:p|div|li|h[1-6])>|<br\s*/?>~i', "\n", $job['description'] ?? $job['excerpt'] ?? '')),ENT_QUOTES|ENT_HTML5,'UTF-8'));
  $type=strtolower($job['employmentType'] ?? '');
  // Contract employment alone is not a freelance project. Require explicit project/freelance evidence.
  $gig=$type==='contractor' && preg_match('/freelanc|independent contractor|project[- ]based|paid (?:task|project)|per[- ]project/i',($job['title'] ?? '').' '.$description.' '.implode(' ',(array)($job['categories'] ?? [])));
  $pool=preg_match('/^(?:data|design|engineering|marketing) community$|talent (?:pool|network|community)|general application|not an active (?:job|opening)|future opportunities|join our (?:network|community)/i',($job['title'] ?? '').' '.$description);
  return ['reference'=>$job['guid'],'title'=>$job['title'] ?? '', 'description'=>$description,
   'provider_name'=>$job['companyName'] ?? '', 'source_url'=>$link,'contact_url'=>$link,'contact_policy'=>'provider_application',
   'delivery_mode'=>$global?'global':'remote','allowed_countries'=>array_values(array_unique($countries)),
   'location'=>$global?'Worldwide':implode(', ',$countries),'timezone_offsets'=>$offsets,
   'posted_at'=>$this->date($job['pubDate'] ?? null),'expires_at'=>$this->date($job['expiryDate'] ?? null),
   'job_type'=>$type==='full time'?'full-time':($type==='part time'?'part-time':($type==='intern'?'internship':'contract')),
   'opportunity_kind'=>$gig?'gig':'job','availability'=>$pool?'talent-network':'active-opening',
   'currency_code'=>($job['currency'] ?? null) ?: 'USD','price_min'=>$job['minSalary'] ?? 0,'price_max'=>$job['maxSalary'] ?? 0,
   'salary_period'=>$job['salaryPeriod'] ?? 'annual','industry'=>$job['parentCategories'] ?? [],
   'attribution'=>'Himalayas','no_syndication'=>true,'terms_url'=>'https://himalayas.app/terms'];
 }
 private function country(string $name):?string{foreach(config('marketplace.discovery_countries') as $code=>$label)if(strcasecmp($name,$code)===0 || strcasecmp($name,$label)===0)return $code;return null;}
 private function timezoneAllowed(string $country,array $offsets):bool{
  try{$zones=\DateTimeZone::listIdentifiers(\DateTimeZone::PER_COUNTRY,$country);foreach($zones as $zone){$tz=new \DateTimeZone($zone);$jan=(new \DateTimeImmutable('2026-01-15',new \DateTimeZone('UTC')));$jul=(new \DateTimeImmutable('2026-07-15',new \DateTimeZone('UTC')));$standard=min($tz->getOffset($jan),$tz->getOffset($jul))/3600;foreach($offsets as $offset)if(is_numeric($offset)&&(float)$offset===(float)$standard)return true;}}catch(\Throwable $e){}return false;
 }
 private function date($v):?string{if(!$v)return null;try{return is_numeric($v)?Carbon::createFromTimestampUTC((int)$v)->toIso8601String():Carbon::parse($v)->toIso8601String();}catch(\Throwable $e){return null;}}
}
