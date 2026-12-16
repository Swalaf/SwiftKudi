@extends('layouts.app')
@section('title')
Learn - SwiftKudi Knowledge Hub | Earning Guides & Tutorials
@endsection
@section('meta_description')
Learn how to earn money online in Nigeria with SwiftKudi. Guides on micro-task platforms, freelancing, digital products, and social media growth.
@endsection
@section('canonical')
https://swiftkudi.com/learn
@endsection
@push('meta')
<script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "CollectionPage",
        "name": "SwiftKudi Learning Hub",
        "description": "Guides on earning money online in Nigeria through micro-tasks, freelancing, digital products, and growth marketing.",
        "publisher": {
            "@type": "Organization",
            "name": "SwiftKudi"
        },
        "mainEntity": {
            "@type": "ItemList",
            "itemListElement": [
                {"@type": "ListItem", "position": 1, "name": "How Micro-Task Platforms Work"},
                {"@type": "ListItem", "position": 2, "name": "How to Earn Online in Nigeria"},
                {"@type": "ListItem", "position": 3, "name": "Freelancing Beginner Guide"},
                {"@type": "ListItem", "position": 4, "name": "Digital Product Selling Guide"},
                {"@type": "ListItem", "position": 5, "name": "Social Media Growth Strategies"}
            ]
        }
    }
    </script>
@endpush
@section('content')
<article class="sf-prose">

        <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">SwiftKudi Learning Hub</h1>
        <p style=" font-size: 1.25rem; margin-bottom: 3rem; max-width: 600px;">
            Learn how to earn money online in Nigeria. Expert guides on micro-tasks, freelancing, digital products, and growth marketing.
        </p>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
            <!-- Article 1 -->
            <article style=" border-radius: 1rem; overflow: hidden; border: 1px solid #334155;">
                <div style=" height: 150px; display: flex; align-items: center; justify-content: center; font-size: 3rem;">
                    📋
                </div>
                <div style="padding: 1.5rem;">
                    <span style="  padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem;">Beginner</span>
                    <h2 style="font-size: 1.25rem; margin: 1rem 0; ">How Micro-Task Platforms Work</h2>
                    <p style=" margin-bottom: 1rem;">Learn the basics of micro-task platforms and how to maximize your earnings.</p>
                    <a href="/learn/how-micro-task-platforms-work" style="">Read Guide →</a>
                </div>
            </article>

            <!-- Article 2 -->
            <article style=" border-radius: 1rem; overflow: hidden; border: 1px solid #334155;">
                <div style=" height: 150px; display: flex; align-items: center; justify-content: center; font-size: 3rem;">
                    🇳🇬
                </div>
                <div style="padding: 1.5rem;">
                    <span style="  padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem;">Nigeria</span>
                    <h2 style="font-size: 1.25rem; margin: 1rem 0; ">How to Earn Online in Nigeria</h2>
                    <p style=" margin-bottom: 1rem;">Complete guide to legitimate online earning opportunities in Nigeria.</p>
                    <a href="/learn/how-to-earn-online-nigeria" style="">Read Guide →</a>
                </div>
            </article>

            <!-- Article 3 -->
            <article style=" border-radius: 1rem; overflow: hidden; border: 1px solid #334155;">
                <div style=" height: 150px; display: flex; align-items: center; justify-content: center; font-size: 3rem;">
                    💼
                </div>
                <div style="padding: 1.5rem;">
                    <span style="  padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem;">Freelance</span>
                    <h2 style="font-size: 1.25rem; margin: 1rem 0; ">Freelancing Beginner Guide</h2>
                    <p style=" margin-bottom: 1rem;">Start your freelance career with these essential tips and strategies.</p>
                    <a href="/learn/freelancing-beginner-guide" style="">Read Guide →</a>
                </div>
            </article>

            <!-- Article 4 -->
            <article style=" border-radius: 1rem; overflow: hidden; border: 1px solid #334155;">
                <div style=" height: 150px; display: flex; align-items: center; justify-content: center; font-size: 3rem;">
                    🛒
                </div>
                <div style="padding: 1.5rem;">
                    <span style="  padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem;">Business</span>
                    <h2 style="font-size: 1.25rem; margin: 1rem 0; ">Digital Product Selling Guide</h2>
                    <p style=" margin-bottom: 1rem;">Create and sell digital products for passive income.</p>
                    <a href="/learn/digital-product-selling-guide" style="">Read Guide →</a>
                </div>
            </article>

            <!-- Article 5 -->
            <article style=" border-radius: 1rem; overflow: hidden; border: 1px solid #334155;">
                <div style=" height: 150px; display: flex; align-items: center; justify-content: center; font-size: 3rem;">
                    📈
                </div>
                <div style="padding: 1.5rem;">
                    <span style="  padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem;">Marketing</span>
                    <h2 style="font-size: 1.25rem; margin: 1rem 0; ">Social Media Growth Strategies</h2>
                    <p style=" margin-bottom: 1rem;">Grow your social media presence and monetize your following.</p>
                    <a href="/learn/social-media-growth-strategies" style="">Read Guide →</a>
                </div>
            </article>
        </div>

</article>
@endsection
