<?php
namespace App\Http\Controllers;
use App\Models\{DigitalProduct,ProfessionalService,GrowthListing};
use App\Services\{DiscoveryFeed,OpportunityContact};
use Illuminate\Http\Request;
final class DirectDealController extends Controller {
 public function __invoke(Request $r,string $kind,int $id,OpportunityContact $contacts){
  $classes=['product'=>DigitalProduct::class,'service'=>ProfessionalService::class,'growth'=>GrowthListing::class];abort_unless(isset($classes[$kind]),404);
  $record=$classes[$kind]::findOrFail($id);
  if($kind==='product')abort_unless($record->is_active,404);else abort_unless($record->status==='active',404);
  if($kind!=='growth')abort_unless(app(DiscoveryFeed::class)->eligible($record,app(DiscoveryFeed::class)->country($r)),403);
  // One free listing a month; after that the page offers the one-tap unlock instead of the details.
  $pass=app(\App\Services\SwiftKudiPass::class);
  if((int)$record->user_id!==(int)$r->user()->id){
   if(!$pass->mayReach($r->user(),$kind,$id))return view('pass.unlock',['action'=>'contact','title'=>$record->title ?? $record->name ?? 'This listing']);
   $pass->recordReach($r->user(),$kind,$id);
  }
  $details=$contacts->details($record);$links=[];foreach(array_keys($details) as $channel){$link=$contacts->link($record,$channel,$contacts->draft($record));if($link)$links[$channel]=$link;}
  $chat=null;
  if(!$record->is_external && $record->user_id && $record->user_id!==$r->user()->id){$types=['product'=>'digital_product','service'=>'professional_service','growth'=>'growth_service'];$chat=route('chat.open',[$types[$kind],$record->id,$record->user_id]);}
  return view('payments.direct-deal',compact('record','links','chat'));
 }
}
