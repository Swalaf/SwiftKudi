{{-- An applicant's contact details on the employer's proposal list, or a locked note. --}}
@php($whatsapp = $applicant->freelancerProfile?->whatsapp)
<div class="sk-applicant-contact">
    @if($visible)
        <a href="mailto:{{ $applicant->email }}"><i class="far fa-envelope" aria-hidden="true"></i> {{ $applicant->email }}</a>
        @if($applicant->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $applicant->phone) }}"><i class="fas fa-phone" aria-hidden="true"></i> {{ $applicant->phone }}</a>@endif
        @if($whatsapp)<a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp</a>@endif
    @else
        <span class="sk-locked"><i class="fas fa-lock" aria-hidden="true"></i> Phone and email hidden. Unlock above to see every applicant's.</span>
    @endif
</div>
