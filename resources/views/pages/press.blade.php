@extends('layouts.app')
@section('title')
Press & Media Mentions | SwiftKudi
@endsection
@section('meta_description')
SwiftKudi presence on leading platforms. Find us on Product Hunt, LinkedIn, GitHub, and more.
@endsection
@section('canonical')
https://swiftkudi.com/press
@endsection
@push('meta')
<script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "CollectionPage",
        "name": "SwiftKudi - Platform Presence",
        "description": "Find SwiftKudi on leading tech platforms and directories.",
        "publisher": {"@type": "Organization", "name": "SwiftKudi"},
        "mainEntity": {
            "@type": "ItemList",
            "itemListElement": [
                {"@type": "ListItem", "position": 1, "name": "Product Hunt", "url": "https://www.producthunt.com/posts/swiftkudi"},
                {"@type": "ListItem", "position": 2, "name": "GitHub", "url": "https://github.com/swiftkudi"},
                {"@type": "ListItem", "position": 3, "name": "LinkedIn", "url": "https://linkedin.com/company/swiftkudi"},
                {"@type": "ListItem", "position": 4, "name": "Twitter", "url": "https://twitter.com/swiftkudi"}
            ]
        }
    }
    </script>
@endpush
@section('content')
<article class="sf-prose">

        <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">SwiftKudi Platform Presence</h1>
        <p style=" font-size: 1.25rem; margin-bottom: 3rem;">
            Find SwiftKudi on leading platforms and directories. Our presence across multiple channels builds trust and authority.
        </p>

        <!-- Tech Platforms -->
        <section style="margin-bottom: 3rem;">
            <h2 style=" margin-bottom: 1.5rem;">🚀 Tech Platforms</h2>
            <div style="display: grid; gap: 1rem;">

                <a href="https://www.producthunt.com/posts/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>🦅 Product Hunt</span>
                    <span style="">→</span>
                </a>

                <a href="https://github.com/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>💻 GitHub</span>
                    <span style="">→</span>
                </a>

                <a href="https://www.indiehackers.com/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>🔥 IndieHackers</span>
                    <span style="">→</span>
                </a>

                <a href="https://news.ycombinator.com" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>📰 Hacker News</span>
                    <span style="">→</span>
                </a>

                <a href="https://www.crunchbase.com/organization/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>📊 Crunchbase</span>
                    <span style="">→</span>
                </a>

            </div>
        </section>

        <!-- Software Directories -->
        <section style="margin-bottom: 3rem;">
            <h2 style=" margin-bottom: 1.5rem;">📁 Software Directories</h2>
            <div style="display: grid; gap: 1rem;">

                <a href="https://www.g2.com/products/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>⭐ G2</span>
                    <span style="">→</span>
                </a>

                <a href="https://www.capterra.com/p/234567/SwiftKudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>📋 Capterra</span>
                    <span style="">→</span>
                </a>

                <a href="https://alternativeto.net/software/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>🔄 AlternativeTo</span>
                    <span style="">→</span>
                </a>

            </div>
        </section>

        <!-- Social & Content -->
        <section style="margin-bottom: 3rem;">
            <h2 style=" margin-bottom: 1.5rem;">📱 Social & Content</h2>
            <div style="display: grid; gap: 1rem;">

                <a href="https://linkedin.com/company/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>💼 LinkedIn</span>
                    <span style="">→</span>
                </a>

                <a href="https://twitter.com/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>🐦 Twitter/X</span>
                    <span style="">→</span>
                </a>

                <a href="https://medium.com/@swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>📝 Medium</span>
                    <span style="">→</span>
                </a>

                <a href="https://dev.to/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>💻 Dev.to</span>
                    <span style="">→</span>
                </a>

                <a href="https://www.reddit.com/r/swiftkudi" target="_blank" style=" padding: 1rem; border-radius: 0.5rem; text-decoration: none;  display: flex; justify-content: space-between; align-items: center;">
                    <span>🤝 Reddit</span>
                    <span style="">→</span>
                </a>

            </div>
        </section>

        <!-- CTA -->
        <div style=" padding: 2rem; border-radius: 1rem; text-align: center;">
            <h3 style=" margin-bottom: 1rem;">List SwiftKudi on Your Platform</h3>
            <p style=" margin-bottom: 1.5rem;">
                Know a platform where SwiftKudi should be listed? Let us know!
            </p>
            <a href="mailto:partnerships@swiftkudi.com" style="  padding: 0.75rem 1.5rem; border-radius: 0.5rem; text-decoration: none; font-weight: 600;">
                Contact Us
            </a>
        </div>

</article>
@endsection
