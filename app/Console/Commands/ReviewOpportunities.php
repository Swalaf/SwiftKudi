<?php
namespace App\Console\Commands;
use App\Models\OpportunityCandidate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class ReviewOpportunities extends Command
{
 protected $signature='opportunities:review {id?} {--approve} {--reject} {--country=*} {--worldwide} {--evidence=} {--note=} {--kind=} {--deadline=}';
 protected $description='Inspect source health and pending records; approve only evidence-backed opportunity eligibility and reuse';
 public function handle():int {
  if (!$this->argument('id')) {
   $this->table(['ID','Source','Kind','Title','Status'],OpportunityCandidate::latest('checked_at')->limit(30)->get()->map(fn($r)=>[$r->id,$r->source_key,$r->kind,$r->title,$r->status])->all());
   $this->table(['Source','Status','Fetched','Accepted','At','Error'],DB::table('opportunity_collection_runs')->latest('id')->limit(10)->get()->map(fn($r)=>[$r->source_key,$r->status,$r->fetched,$r->accepted,$r->created_at,$r->error])->all());return 0;
  }
  $r=OpportunityCandidate::findOrFail($this->argument('id'));
  if (!$this->option('approve') && !$this->option('reject')) {$this->line(json_encode($r->toArray(),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));return 0;}
  if ($this->option('approve') && $this->option('reject')) {$this->error('Choose one decision.');return 2;}
  if (!$this->option('note')) {$this->error('A review note is required.');return 2;}
  if ($this->option('reject')) {\App\Models\Job::where('source_name',config('opportunity-sources.'.$r->source_key.'.name'))->where('source_reference',$r->reference)->update(['source_checked_at'=>null]);$r->update(['status'=>'rejected','review_note'=>$this->option('note')]);return 0;}
  $countries=array_map('strtoupper',$this->option('country'));
  foreach ($countries as $c) if (!array_key_exists($c,config('marketplace.discovery_countries',[]))) {$this->error('Invalid country.');return 2;}
  if ($countries && $this->option('worldwide')) {$this->error('Choose worldwide or specific countries, not both.');return 2;}
  $evidence=$this->option('evidence');
  if ((!$countries && !$this->option('worldwide')) || !filter_var($evidence,FILTER_VALIDATE_URL) || parse_url($evidence,PHP_URL_SCHEME)!=='https') {$this->error('Provide verified countries or --worldwide and an HTTPS --evidence URL.');return 2;}
  $kind=$this->option('kind') ?: $r->kind;
  if (!in_array($kind,['gig','job','ai-task','paid-task','funding'],true)) {$this->error('Unsupported kind.');return 2;}
  try {$deadline=$this->option('deadline') ? \Illuminate\Support\Carbon::parse($this->option('deadline')) : $r->deadline;}catch(\Throwable $e){$this->error('Invalid deadline.');return 2;}
  if ($deadline && $deadline->isPast()) {$this->error('Deadline is past.');return 2;}
  if ($kind==='funding' && !$deadline) {$this->error('Funding requires a verified deadline.');return 2;}
  $r->update(['status'=>'approved','kind'=>$kind,'eligible_countries'=>$countries,'worldwide'=>(bool)$this->option('worldwide'),
   'evidence_url'=>$evidence,'review_note'=>$this->option('note'),'deadline'=>$deadline]);
  $this->info('Approved. Your note must document source reuse, applicant requirements and the application/payout route.');return 0;
 }
}
