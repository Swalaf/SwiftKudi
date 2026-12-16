@extends('layouts.admin')
@section('title','Activations · SwiftKudi')
@section('page_title','Activation records')
@section('content')
<header class="ac-heading"><div><span class="marketplace-eyebrow">Account access</span><h1>Activation activity.</h1><p>Recorded activation fees, referral rewards and platform revenue.</p></div><a href="{{ route('admin.revenue.index') }}" class="ac-button secondary">Revenue overview</a></header>
<form method="GET" class="ac-filters"><label>From<input type="date" name="start_date" value="{{ $startDate->toDateString() }}"></label><label>Until<input type="date" name="end_date" value="{{ $endDate->toDateString() }}"></label><button class="ac-button">Apply dates</button></form>
<div class="ac-table-wrap"><table class="ac-table"><thead><tr><th>Member</th><th>Date</th><th>Fee (NGN)</th><th>Referral reward (NGN)</th><th>Platform revenue (NGN)</th><th>Status</th></tr></thead><tbody>@forelse($activations as $activation)<tr><td>{{ optional($activation->user)->name??'Unavailable member' }}</td><td>{{ optional($activation->activated_at??$activation->created_at)->format('j M Y') }}</td><td>{{ number_format((float)$activation->activation_fee,2) }}</td><td>{{ number_format((float)$activation->referral_bonus,2) }}</td><td>{{ number_format((float)$activation->platform_revenue,2) }}</td><td>{{ ucfirst($activation->status) }}</td></tr>@empty<tr><td colspan="6">No activations in this date range.</td></tr>@endforelse</tbody></table></div>{{ $activations->withQueryString()->links() }}
@endsection
