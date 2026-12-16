@extends('personal.shell')
@section('title','Ready to connect · SwiftKudi')
@section('personal_content')
<header class="pe-hero"><div><span class="pe-eyebrow">Review. Open. Send when you’re ready.</span><h1>Your introduction is ready.</h1><p>{{ $record->title }}</p></div></header><section class="pe-panel pe-stack"><div class="pe-draft">{{ $p['message'] }}</div><a class="pe-button" href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ ['email'=>'Open email draft','whatsapp'=>'Open WhatsApp draft','phone'=>'Open phone dialler'][$p['channel']] }} ↗</a><p class="pe-muted">Your device needs a compatible app. Nothing has been sent or called automatically. This is recorded as “prepared”, not “applied”.</p><a class="pe-link" href="{{ route('personal.desk') }}">Track my progress or set a reminder</a></section>
@endsection
