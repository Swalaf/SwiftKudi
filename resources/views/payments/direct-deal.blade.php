@extends('layouts.app')
@section('title','Contact the provider')
@section('content')
<div class="max-w-2xl mx-auto px-4 py-10 space-y-5"><h1 class="text-3xl font-bold">Connect directly</h1><h2 class="text-xl">{{ $record->title }}</h2><p>Agree the scope, price, delivery and payment method with the provider. SwiftKudi will not take or hold the provider’s payment, and this deal has no SwiftKudi escrow protection.</p>
@if($chat)<a class="inline-block rounded-lg bg-indigo-600 px-5 py-3 text-white" href="{{ $chat }}">Message provider</a>@endif
@foreach($links as $channel=>$link)<a class="inline-block rounded-lg border border-indigo-400 px-5 py-3" href="{{ $link }}" rel="noopener">{{ ['email'=>'Draft an email','whatsapp'=>'Open WhatsApp draft','phone'=>'Call provider'][$channel] }}</a>@endforeach
@if(!$chat && !$links)<p>There is no usable contact method on this listing. No payment has been taken. Please choose another provider.</p>@endif
<p class="text-sm text-gray-400">Check the provider and agree written terms before paying. Contact links prepare your action; nothing is sent automatically.</p><a href="{{ route('platform-fees.index') }}" class="underline">SwiftKudi’s own fees</a></div>
@endsection
