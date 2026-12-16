@extends('layouts.app')
@section('title')
About Swiftkudi - Our Mission & Expertise
@endsection
@section('meta_description')
Learn about Swiftkudi - the premier freelance marketplace connecting businesses with skilled freelancers in Nigeria and globally. Our mission is to empower businesses with reliable talent.
@endsection
@section('canonical')
https://swiftkudi.com/about-author
@endsection
@push('meta')
<script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "Swiftkudi",
        "url": "https://swiftkudi.com",
        "logo": "https://swiftkudi.com/logo.png",
        "description": "Premier freelance marketplace connecting businesses with skilled freelancers in Nigeria and globally.",
        "foundingDate": "2023",
        "areaServed": {
            "@type": "Country",
            "name": "Nigeria"
        },
        "serviceType": ["Freelance Marketplace", "Task Posting", "Professional Services"],
        "contactPoint": {
            "@type": "ContactPoint",
            "contactType": "Customer Support",
            "email": "support@swiftkudi.com"
        },
        "sameAs": [
            "https://twitter.com/swiftkudi",
            "https://facebook.com/swiftkudi",
            "https://instagram.com/swiftkudi",
            "https://linkedin.com/company/swiftkudi"
        ]
    }
    </script>
@endpush
@section('content')
<article class="sf-prose">

        <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">About Swiftkudi</h1>
        <p style=" margin-bottom: 2rem;">Empowering Businesses with Quality Talent</p>

        <section style="margin-bottom: 2rem;">
            <h2 style=" margin-bottom: 1rem;">Our Mission</h2>
            <p>Swiftkudi exists to bridge the gap between businesses needing work done and skilled freelancers seeking opportunities. We help people discover opportunities and connect with providers. New buyer/provider payments are agreed directly; SwiftKudi collects only its own platform fees.</p>
        </section>

        <section style="margin-bottom: 2rem;">
            <h2 style=" margin-bottom: 1rem;">Our Expertise</h2>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 1rem; padding: 1rem;  border-radius: 8px;">
                    <strong style="">Freelance Marketplace</strong>
                    <p style="margin-top: 0.5rem;">Connecting businesses with verified freelancers across various skill categories.</p>
                </li>
                <li style="margin-bottom: 1rem; padding: 1rem;  border-radius: 8px;">
                    <strong style="">Direct Provider Connections</strong>
                    <p style="margin-top: 0.5rem;">Protecting funds until work is completed and approved.</p>
                </li>
                <li style="margin-bottom: 1rem; padding: 1rem;  border-radius: 8px;">
                    <strong style="">Milestone-Based Projects</strong>
                    <p style="margin-top: 0.5rem;">Breaking projects into manageable phases for better control.</p>
                </li>
                <li style="margin-bottom: 1rem; padding: 1rem;  border-radius: 8px;">
                    <strong style="">Quality Guarantees</strong>
                    <p style="margin-top: 0.5rem;">Ensuring satisfaction through our review and dispute system.</p>
                </li>
            </ul>
        </section>

        <section style="margin-bottom: 2rem;">
            <h2 style=" margin-bottom: 1rem;">What Sets Us Apart</h2>
            <ol style="padding-left: 1.5rem;">
                <li style="margin-bottom: 0.5rem;"><strong>Nigeria Focus:</strong> Understanding local market needs</li>
                <li style="margin-bottom: 0.5rem;"><strong>Clear Payment Terms:</strong> SwiftKudi fees are separate from provider payments</li>
                <li style="margin-bottom: 0.5rem;"><strong>Quality Verification:</strong> Vetted professionals</li>
                <li style="margin-bottom: 0.5rem;"><strong>Dispute Resolution:</strong> Fair mediation when needed</li>
                <li style="margin-bottom: 0.5rem;"><strong>24/7 Support:</strong> Always available assistance</li>
            </ol>
        </section>

        <section style="margin-bottom: 2rem;">
            <h2 style=" margin-bottom: 1rem;">Connect With Us</h2>
            <p>Learn more about our services and connect on social media:</p>
            <ul style="list-style: none; padding: 0; display: flex; gap: 1rem; flex-wrap: wrap;">
                <li><a href="https://twitter.com/swiftkudi" style="">Twitter</a></li>
                <li><a href="https://facebook.com/swiftkudi" style="">Facebook</a></li>
                <li><a href="https://linkedin.com/company/swiftkudi" style="">LinkedIn</a></li>
                <li><a href="https://instagram.com/swiftkudi" style="">Instagram</a></li>
            </ul>
        </section>

</article>
@endsection
