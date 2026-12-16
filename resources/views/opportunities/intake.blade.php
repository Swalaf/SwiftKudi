@extends('layouts.admin')
@section('title','Opportunity intake | SwiftKudi Admin')
@section('content')
<div class="ac-intake"><div class="ac-intake-inner"><div class="ac-heading"><div><span class="ac-eyebrow">ADMIN / SOURCE OPERATIONS</span><h1>Opportunity intake.</h1><p>Sources refresh at their configured intervals. Review source reuse, original application route, applicant requirements and payout availability before approving. A public post is a lead, not a verified assignment.</p></div></div>
@if(session('success'))<p role="status">{{ session('success') }}</p>@endif
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<details class="ac-card"><summary>Recent collection runs</summary><div style="overflow:auto"><table style="width:100%;text-align:left"><thead><tr><th>Source</th><th>Status</th><th>Fetched</th><th>Accepted</th><th>Time</th><th>Issue</th></tr></thead><tbody>@foreach($runs as $run)<tr><td>{{ $run->source_key }}</td><td>{{ $run->status }}</td><td>{{ $run->fetched }}</td><td>{{ $run->accepted }}</td><td>{{ $run->created_at }}</td><td>{{ $run->error }}</td></tr>@endforeach</tbody></table></div></details>
<form method="GET" class="ac-filters"><label>Status<select name="status">@foreach(['pending','approved','published','rejected','expired'] as $value)<option @if($status===$value) selected @endif>{{ $value }}</option>@endforeach</select></label><label>Type<select name="kind"><option value="">All types</option>@foreach(['gig','job','ai-task','paid-task','funding'] as $kind)<option value="{{ $kind }}" @if(request('kind')===$kind) selected @endif>{{ $kind }}</option>@endforeach</select></label><button class="ac-button">Filter intake</button></form>
@forelse($candidates as $candidate)
<article style="padding:24px;margin:24px 0;border:1px solid var(--ac-line);border-radius:14px;background:var(--brand-panel)"><p class="ac-eyebrow">{{ $candidate->source_key }} · {{ $candidate->kind }} · #{{ $candidate->id }}</p><h2>{{ $candidate->title }}</h2><p>{{ $candidate->summary }}</p><p>Original date: {{ $candidate->published_at?->format('j M Y') ?? 'Unknown — cannot publish' }} · Last checked: {{ $candidate->checked_at->diffForHumans() }}</p><a class="ac-button secondary" href="{{ $candidate->source_url }}" target="_blank" rel="noopener noreferrer">Inspect original record ↗</a>
<details><summary>Review and decide</summary><form method="POST" action="{{ route('opportunities.intake.update',$candidate) }}" class="ac-filters">@csrf
<label>Type<select name="kind">@foreach(['gig'=>'Freelance project','job'=>'Employment','ai-task'=>'AI task','paid-task'=>'Paid task','funding'=>'Funding'] as $value=>$label)<option value="{{ $value }}" @if($candidate->kind===$value) selected @endif>{{ $label }}</option>@endforeach</select></label>
<label>Confirmed eligible countries<select name="countries[]" multiple size="5">@foreach(config('marketplace.discovery_countries') as $code=>$name)<option value="{{ $code }}" @if(in_array($code,$candidate->eligible_countries ?? [])) selected @endif>{{ $name }}</option>@endforeach</select></label>
<label><input type="checkbox" name="worldwide" value="1" @if($candidate->worldwide) checked @endif> Explicitly worldwide, with no contradictory exclusions</label>
<label>Evidence URL<input type="url" name="evidence" value="{{ $candidate->evidence_url }}" placeholder="https://original-provider.example/requirements"></label>
<label>Verified deadline (required for funding)<input type="date" name="deadline" value="{{ $candidate->deadline?->toDateString() }}"></label>
<label>Review notes<textarea name="note" minlength="15" maxlength="3000" required placeholder="Document reuse permission, eligibility, application route, payout restrictions and any costs.">{{ $candidate->review_note }}</textarea></label>
<div style="display:flex;gap:16px;flex-wrap:wrap"><button class="ac-button" name="decision" value="approve">Approve reviewed record</button><button class="ac-button secondary" name="decision" value="reject">Reject record</button></div>
</form></details></article>
@empty<div class="ac-empty"><h2>No records in this queue.</h2></div>@endforelse
{{ $candidates->links() }}
</div></div>
@endsection
