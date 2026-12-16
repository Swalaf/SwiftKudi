<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
class CatalogueFeed
{
 public function fetch(array $source):array {
  if ($source['adapter']==='osm') {
   $rows=app(OpenStreetMapFeed::class)->fetch($source['bbox'],150);
   return ['type'=>'services','items'=>array_values(array_filter(array_map(function($r)use($source){
    $tags=$r['osm_tags'];
    // Retail shops are not professional or artisan services; no invented individual profiles.
    if (($r['provider_kind'] ?? '') !== 'artisan' && !isset($tags['craft']) && !in_array($tags['office'] ?? '',['accountant','architect','consulting','engineer','financial','insurance','it','lawyer','notary','real_estate','surveyor','tax_advisor','therapist','translator','advertising_agency','graphic_design'],true) && !in_array($tags['amenity'] ?? '',['clinic','dentist','doctors','veterinary'],true)) return null;
    if (empty($tags['website']) && empty($tags['contact:website']) && empty($tags['email']) && empty($tags['contact:email']) && empty($tags['phone']) && empty($tags['contact:phone'])) return null;
    $r['country_code']=$source['country'];$r['city']=$r['city'] ?: $source['city'];
    $r['contact_email']=$tags['contact:email'] ?? $tags['email'] ?? null;
    $r['contact_phone']=$tags['contact:phone'] ?? $tags['phone'] ?? null;
    $r['contact_policy']='public_business_contact';$r['data_license']='ODbL 1.0';$r['attribution']='© OpenStreetMap contributors';
    return $r;
   },$rows)))];
  }
  if ($source['adapter']==='wordpress') {
   $data=$this->get('https://api.wordpress.org/plugins/info/1.2/',['action'=>'query_plugins','request'=>['browse'=>'popular','per_page'=>24]])->json('plugins');
   if (!is_array($data)) throw new RuntimeException('Unexpected WordPress catalogue.');
   $data=array_values(array_filter($data,fn($p)=>!$this->blocked($source,$p['slug'] ?? '',strip_tags($p['author'] ?? ''))));
   return ['type'=>'products','items'=>array_map(fn($p)=>[
    'reference'=>$p['slug'],'title'=>html_entity_decode($p['name'],ENT_QUOTES|ENT_HTML5,'UTF-8'),
    'description'=>'WordPress plugin: '.strip_tags($p['short_description'] ?? $p['name']).' Free repository download; optional paid features may have separate terms. Check compatibility and the original licence.',
    'source_url'=>'https://wordpress.org/plugins/'.$p['slug'].'/','contact_url'=>'https://wordpress.org/plugins/'.$p['slug'].'/',
    'provider_name'=>strip_tags($p['author'] ?? 'Plugin author'),'origin'=>'external','delivery_mode'=>'global',
    'product_kind'=>'digital','price'=>0,'is_free'=>true,'currency_code'=>'USD',
    'tags'=>['WordPress','Software','Free download'],'version'=>$p['version'] ?? null,
    'licence_url'=>'https://wordpress.org/plugins/'.$p['slug'].'/',
   ],$data)];
  }
  if ($source['adapter']==='adafruit') {
   $data=$this->get('https://www.adafruit.com/api/products')->json();
   if (!is_array($data)) throw new RuntimeException('Unexpected merchant catalogue.');
   $items=collect($data)->filter(fn($p)=>is_array($p) && (is_numeric($p['product_stock'] ?? '') ? (int)$p['product_stock']>0 : strtolower(trim($p['product_stock'] ?? ''))==='in stock') && !preg_match('/discontinued|no longer/i',$p['discontinue_status'] ?? '') && ($p['products_virtual'] ?? '0')==='0')
    ->reject(fn($p)=>preg_match('/battery|lipo|lithium|gift cert|subscription/i',$p['product_name'] ?? ''))
    ->sortByDesc('date_added')->take(60)->map(fn($p)=>[
      'reference'=>(string)$p['product_id'],'title'=>$p['product_name'],
      'description'=>$p['product_name'].' — physical hardware sold and fulfilled by Adafruit. Check the merchant for current stock, shipping charges, import costs and item-specific delivery restrictions.',
      'source_url'=>$p['product_url'],'contact_url'=>$p['product_url'],'provider_name'=>'Adafruit','origin'=>'external',
      'delivery_mode'=>'remote','allowed_countries'=>$source['shipping_countries'],'product_kind'=>'physical',
      'price'=>(float)str_replace([',','$'],'',(string)$p['product_price']),
      'stock_status'=>(string)$p['product_stock'],'currency_code'=>'USD','tags'=>['Hardware','Electronics'],
      'shipping_policy_url'=>$source['shipping_evidence'],'shipping_policy_reviewed_on'=>$source['shipping_reviewed_on'],
      // Adafruit explicitly forbids hotlinking images. No image URL is copied into the display.
    ])->values()->all();
   return ['type'=>'products','items'=>$items];
  }
  throw new RuntimeException('Unsupported catalogue adapter.');
 }
 /** Rights holders who asked us to remove their products: skip by slug or by publisher name. */
 public function blocked(array $source,string $slug,string $author):bool {
  if (in_array(strtolower($slug),array_map('strtolower',$source['blocked_slugs'] ?? []),true)) return true;
  $author=strtolower($author);
  foreach ($source['blocked_authors'] ?? [] as $name) if ($name!=='' && str_contains($author,strtolower($name))) return true;
  return false;
 }

 private function get(string $url,array $params=[]) {
  $r=Http::withHeaders(['User-Agent'=>'SwiftKudiOpportunityBot/1.0 (+https://swiftkudi.com)'])->withOptions(['allow_redirects'=>false])->timeout(45)->get($url,$params);
  if (!$r->successful()) throw new RuntimeException('Catalogue returned HTTP '.$r->status());
  if (strlen($r->body())>15_000_000) throw new RuntimeException('Catalogue exceeds size limit.');
  return $r;
 }
}
