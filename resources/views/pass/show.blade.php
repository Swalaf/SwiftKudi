@extends('layouts.app')
@section('title', 'SwiftKudi Pass | SwiftKudi')
@section('robots', 'noindex,nofollow')
@section('content')
@php
    $reasons = [
        'apply' => "You've used your free application for this month.",
        'contact' => "You've used your free new conversation with a provider for this month.",
        'post_job' => "You've used your free job post for this month.",
    ];
@endphp
<div class="skx-page">
    <header class="skx-heading">
        <div>
            <p class="skx-eyebrow">SwiftKudi Pass</p>
            <h1>{{ $active ? 'Your Pass is active' : 'Keep going without limits' }}</h1>
            <p>
                @if($active)
                    Unlimited applications and conversations{{ \App\Services\EmployerEarnings::postPrice() > 0 ? '' : ' and job posts' }} until {{ $expires->format('j M Y') }}.
                @elseif($reason && isset($reasons[$reason]))
                    {{ $reasons[$reason] }} Unlock to carry on today, or wait until your free allowance resets on {{ now()->addMonthNoOverflow()->startOfMonth()->format('j M') }}.
                @else
                    SwiftKudi is free to use. The Pass is for members who want to do more than the free monthly allowance.
                @endif
            </p>
        </div>
    </header>

    <div class="skx-dash-grid">
        <section class="skx-panel" aria-labelledby="pass-offer">
            <div class="skx-panel-head">
                <h2 id="pass-offer">@if($pass->weekEnabled() && \App\Services\PlatformFeePayments::only())From ₦{{ number_format($pass->weekPrice()) }} a week @else ₦{{ number_format($pass->price()) }} for {{ $pass->days() }} days @endif</h2>
            </div>
            <ul class="skx-ways">
                <li><a href="{{ route('opportunities.index') }}"><i class="fas fa-paper-plane" aria-hidden="true"></i><span><strong>Unlimited applications</strong><small>Apply to as many jobs and gigs as you like.</small></span></a></li>
                <li><a href="{{ route('opportunities.index', ['type' => 'hire']) }}"><i class="fas fa-comments" aria-hidden="true"></i><span><strong>Unlimited conversations</strong><small>Message any professional or artisan.</small></span></a></li>
                @if(\App\Services\EmployerEarnings::postPrice() <= 0)
                <li><a href="{{ route('jobs.create') }}"><i class="fas fa-briefcase" aria-hidden="true"></i><span><strong>Unlimited job posts</strong><small>Post every role or project you need filled.</small></span></a></li>
                @endif
                <li><a href="{{ route('jobs.applications') }}"><i class="fas fa-arrow-up" aria-hidden="true"></i><span><strong>Your applications shown first</strong><small>Employers see Pass members at the top of their list, with a Pass badge.</small></span></a></li>
            </ul>
            @unless($active)
                @php($weekFirst = $reason && $pass->weekEnabled() && \App\Services\PlatformFeePayments::only())
                @if($weekFirst)
                    {{-- Came here from Apply / Message / Post: the small 7-day unlock is the main offer. --}}
                    <form method="POST" action="{{ route('pass.purchase') }}" class="mt-4">
                        @csrf
                        <input type="hidden" name="plan" value="week">
                        <input type="hidden" name="return" value="{{ $return }}">
                        <button type="submit" class="skx-button" style="width:100%">Unlock {{ $pass->weekDays() }} days for ₦{{ number_format($pass->weekPrice()) }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('pass.purchase') }}" class="mt-{{ $weekFirst ? 2 : 4 }}">
                    @csrf
                    <input type="hidden" name="return" value="{{ $return }}">
                    <button type="submit" class="{{ $weekFirst ? 'skx-save' : 'skx-button' }}" style="width:100%{{ $weekFirst ? ';justify-content:center' : '' }}">{{ $weekFirst ? 'Or get' : 'Get' }} {{ $pass->days() }} days for ₦{{ number_format($pass->price()) }}</button>
                </form>
                @if(!$weekFirst && $pass->weekEnabled() && \App\Services\PlatformFeePayments::only())
                    <form method="POST" action="{{ route('pass.purchase') }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="plan" value="week">
                        <input type="hidden" name="return" value="{{ $return }}">
                        <button type="submit" class="skx-save" style="width:100%;justify-content:center">Or try {{ $pass->weekDays() }} days for ₦{{ number_format($pass->weekPrice()) }}</button>
                    </form>
                @endif
                <p class="skx-note">@if(\App\Services\PlatformFeePayments::only())Pay securely by card, transfer or USSD through Paystack. It doesn't renew automatically, and nothing is charged until you confirm on Paystack.@else Paid from your SwiftKudi wallet (balance ₦{{ number_format($balance, 2) }}). It doesn't renew automatically. Nothing is charged until you tap the button.@endif</p>
            @else
                <form method="POST" action="{{ route('pass.purchase') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="skx-save" style="width:100%;justify-content:center">Add another {{ $pass->days() }} days for ₦{{ number_format($pass->price()) }}</button>
                </form>
            @endunless
        </section>

        <section class="skx-panel" aria-labelledby="pass-usage">
            <div class="skx-panel-head"><h2 id="pass-usage">Your free allowance this month</h2></div>
            <ol class="skx-steps">
                @foreach($usage as $row)
                    <li class="{{ $row['used'] >= $row['allowance'] ? 'is-done' : '' }}">
                        <i class="fas {{ $row['used'] >= $row['allowance'] ? 'fa-circle-check' : 'fa-circle' }}" aria-hidden="true"></i>
                        <span><strong>{{ min($row['used'], $row['allowance']) }} of {{ $row['allowance'] }} {{ $row['label'] }}</strong>
                        <small>{{ $active ? 'Unlimited with your Pass.' : ($row['used'] >= $row['allowance'] ? 'Used up. Resets on the 1st.' : ($row['allowance'] - $row['used']).' left this month.') }}</small></span>
                    </li>
                @endforeach
            </ol>
            <p class="skx-note">Browsing, saving, alerts, messaging and withdrawing your balance are always free.</p>
        </section>
    </div>
</div>
@endsection
