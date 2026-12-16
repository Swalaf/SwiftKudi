{{-- "Built by" banner: who made SwiftKudi and how to hire them on WhatsApp. Self-styled so every layout can use it. --}}
@php($agency = config('agency'))
<aside class="sk-agency" aria-label="Hire the developer of this website">
    <div class="sk-agency-in">
        <p><strong>Want a website or app like this one?</strong> SwiftKudi was designed and built by {{ $agency['name'] }}. We build websites, mobile apps and any other software you need.</p>
        <a href="https://wa.me/{{ $agency['whatsapp'] }}?text={{ rawurlencode($agency['message']) }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Hire us on WhatsApp</a>
    </div>
</aside>
<style>
.sk-agency{background:#2e1a66;color:#ede9fe;padding:14px 16px;font-size:.9rem;line-height:1.5}
.sk-agency-in{max-width:1180px;margin:0 auto;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:10px 20px;text-align:center}
.sk-agency p{margin:0}
.sk-agency strong{color:#fff}
.sk-agency a{display:inline-flex;align-items:center;gap:.45rem;padding:.6rem 1.1rem;border-radius:999px;background:#0b7a43;color:#fff!important;font-weight:700;text-decoration:none;white-space:nowrap}
.sk-agency a:hover{background:#096637}
</style>
