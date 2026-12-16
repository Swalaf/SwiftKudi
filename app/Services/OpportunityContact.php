<?php
namespace App\Services;
class OpportunityContact {
 /** Contacts must be explicitly supplied for this listing; a phone is not assumed to use WhatsApp. */
 public function details($record):array {
  $m=$record->source_metadata ?? [];
  if($record->is_external && ($m['contact_policy'] ?? '')!=='public_business_contact')return [];
  if(($m['contact_invalid'] ?? false)===true)return [];
  $email=filter_var($m['contact_email'] ?? null,FILTER_VALIDATE_EMAIL) ?: null;
  $phone=$this->phone($m['contact_phone'] ?? '');
  $whatsapp=$this->phone($m['contact_whatsapp'] ?? '');
  return array_filter(compact('email','phone','whatsapp'));
 }
 private function phone($value):?string {
  $value=trim((string)$value);$digits=preg_replace('/\D/','',$value);
  return preg_match('/^\+?[0-9 ()-]{7,25}$/',$value) && strlen($digits)>=7 && strlen($digits)<=15?$value:null;
 }
 public function draft($record,?array $profile=null):string {
  $intro=trim((string)($profile['intro'] ?? ''));
  $text="Hello,\n\nI found your listing on SwiftKudi: ".$record->title."\n\n";
  $text.=$intro!==''?$intro:"I would like to discuss the requirements, availability and next steps.";
  foreach(['portfolio'=>'Portfolio','availability'=>'Availability'] as $key=>$label)if(!empty($profile[$key]))$text.="\n\n".$label.': '.$profile[$key];
  return $text."\n\nThank you.";
 }
 public function link($record,string $channel,string $message):?string {
  $d=$this->details($record);
  if($channel==='email' && isset($d['email']))return 'mailto:'.$d['email'].'?subject='.rawurlencode('Enquiry: '.$record->title).'&body='.rawurlencode($message);
  if($channel==='whatsapp' && isset($d['whatsapp']))return 'https://wa.me/'.preg_replace('/\D/','',$d['whatsapp']).'?text='.rawurlencode($message);
  if($channel==='phone' && isset($d['phone']))return 'tel:'.preg_replace('/[^+0-9]/','',$d['phone']);
  return null;
 }
 public function emailLink($record):?string{return $this->link($record,'email',$this->draft($record));}
}
