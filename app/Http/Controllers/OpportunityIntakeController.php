<?php
namespace App\Http\Controllers;
use App\Models\OpportunityCandidate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class OpportunityIntakeController extends Controller
{
 public function __construct() {
  $this->middleware('auth');
  $this->middleware(function($request,$next){abort_unless($request->user()->is_admin,403);return $next($request);});
 }
 public function index(Request $request) {
  $request->validate(['status'=>'nullable|in:pending,approved,published,rejected,expired','kind'=>'nullable|in:gig,job,ai-task,paid-task,funding']);
  $status=$request->query('status','pending');
  $candidates=OpportunityCandidate::where('status',$status)->when($request->filled('kind'),fn($q)=>$q->where('kind',$request->kind))->latest('checked_at')->paginate(15)->withQueryString();
  $runs=DB::table('opportunity_collection_runs')->latest('id')->limit(14)->get();
  return view('opportunities.intake',compact('candidates','runs','status'));
 }
 public function update(Request $request,OpportunityCandidate $candidate) {
  $data=$request->validate(['decision'=>'required|in:approve,reject','note'=>'required|string|min:15|max:3000',
   'evidence'=>'required_if:decision,approve|nullable|url|max:2000','countries'=>'nullable|array',
   'countries.*'=>'in:'.implode(',',array_keys(config('marketplace.discovery_countries'))),'worldwide'=>'nullable|boolean',
   'kind'=>'required|in:gig,job,ai-task,paid-task,funding','deadline'=>'nullable|date|after:today']);
  if ($data['decision']==='reject') {\App\Models\Job::where('source_name',config('opportunity-sources.'.$candidate->source_key.'.name'))->where('source_reference',$candidate->reference)->update(['source_checked_at'=>null]);$candidate->update(['status'=>'rejected','review_note'=>$data['note']]);return back()->with('success','Record rejected.');}
  $request->validate(['deadline'=>($data['kind']==='funding'?'required|':'').'nullable|date|after:today']);
  if ($request->boolean('worldwide') && !empty($data['countries'])) return back()->withErrors(['countries'=>'Choose worldwide or a specific country list, not both.']);
  if (!$request->boolean('worldwide') && empty($data['countries'])) return back()->withErrors(['countries'=>'Select confirmed countries or worldwide availability.']);
  if (parse_url($data['evidence'],PHP_URL_SCHEME)!=='https') return back()->withErrors(['evidence'=>'Use an HTTPS original eligibility/reuse evidence URL.']);
  $candidate->update(['status'=>'approved','review_note'=>$data['note'],'evidence_url'=>$data['evidence'],
   'kind'=>$data['kind'],'eligible_countries'=>$data['countries'] ?? [],'worldwide'=>$request->boolean('worldwide'),'deadline'=>$data['deadline'] ?? null]);
  return back()->with('success','Reviewed record approved. Publication still requires a recent original date and fresh source check.');
 }
}
