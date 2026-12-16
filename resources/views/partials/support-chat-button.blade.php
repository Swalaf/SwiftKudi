{{-- Floating WhatsApp button: click to chat with the agency to hire them. Member support chat stays linked in the footer and on /support. --}}
@unless(request()->routeIs('chat.*', 'admin.*', 'support.chat') || auth()->user()?->is_admin)
    <a href="https://wa.me/{{ config('agency.whatsapp') }}?text={{ rawurlencode(config('agency.message')) }}" class="sk-support-fab sk-wa-fab" target="_blank" rel="noopener" aria-label="Hire {{ config('agency.name') }} on WhatsApp">
        <i class="fab fa-whatsapp" aria-hidden="true"></i><span>Hire us</span>
    </a>
    <style>
    html body a.sk-support-fab.sk-wa-fab.sk-wa-fab{position:fixed;right:16px;z-index:45;display:inline-flex;align-items:center;gap:.5rem;border-radius:999px;background:#0b7a43!important;color:#fff!important;text-decoration:none;box-shadow:0 8px 22px rgba(11,122,67,.35)!important}
    .sk-wa-fab i{font-size:1.35rem!important}
    body.ska .sk-wa-fab,body.marketplace-guest .sk-wa-fab{bottom:20px;padding:.8rem 1rem}
    </style>
@endunless
