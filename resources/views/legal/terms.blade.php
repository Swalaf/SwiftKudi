@extends('layouts.app')
@section('title', 'Terms of Service | SwiftKudi')
@section('meta_description', 'The rules for using SwiftKudi: accounts, what we charge, how direct deals between members work, refunds, conduct and your rights.')
@section('canonical', route('legal.terms'))

@section('content')
@php
    // Bump this date whenever the wording below changes.
    $updated = 'December 9, 2026';
@endphp
<article class="sf-prose">
    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="mb-8">
            <a href="{{ route('home') }}" class="text-indigo-400 hover:text-indigo-300">← Back to Home</a>
            <h1 class="text-3xl font-bold mt-4">Terms of Service</h1>
            <p class="text-gray-400 mt-2">Last updated: {{ $updated }}</p>
            <p class="mt-4">These terms explain how SwiftKudi works and what you and we agree to. We've written them in plain language. Please read them before using SwiftKudi.</p>
        </div>

        <div class="space-y-8 text-gray-200 leading-7">
            <section>
                <h2 class="text-xl font-semibold">1. Who we are and what SwiftKudi is</h2>
                <p>SwiftKudi ("we", "us") runs swiftkudi.com, a marketplace that helps people find work and hire freelancers, artisans and professionals, sell digital products and services, and discover jobs and opportunities.</p>
                <p class="mt-2">SwiftKudi connects people. <strong>We are not a party to the agreements members make with each other</strong>, we are not anyone's employer or agent, and we do not collect, hold or pass on the money members pay each other.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">2. Agreeing to these terms</h2>
                <p>By creating an account or using SwiftKudi, you agree to these Terms and to our <a href="{{ route('legal.privacy') }}" class="underline">Privacy Policy</a>. If you don't agree, please don't use SwiftKudi. You must be at least 18 years old, or old enough to make a binding contract where you live, to create an account.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">3. Your account</h2>
                <ul class="list-disc pl-6 space-y-1">
                    <li>Give accurate information about yourself, your skills and your listings, and keep it up to date.</li>
                    <li>Keep your password and sign-in codes private. You're responsible for activity on your account.</li>
                    <li>One person, one account, unless we agree otherwise. Don't create accounts for someone else without their permission.</li>
                    <li>Tell us straight away through <a href="{{ route('support') }}" class="underline">support</a> if you think someone else has accessed your account.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold">4. SwiftKudi is free</h2>
                <p>SwiftKudi is currently free to use. Joining, browsing, alerts, applying, messaging, posting jobs and gigs, seeing applicants, hiring, listing your services and products, and getting verified cost nothing. We don't take a cut of what members pay each other.</p>
                <p class="mt-2">If we ever introduce a paid feature, we will update these terms and our <a href="{{ route('trust.payments') }}" class="underline">How payments work</a> page first, show the price before you pay, and never charge you for anything you already use for free without your agreement. We never ask you to pay a SwiftKudi fee outside Paystack checkout on swiftkudi.com.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">5. Refunds for earlier SwiftKudi fees</h2>
                <p>If you paid SwiftKudi for a Pass, Boost, verification or hiring fee before it became free, what you bought stays valid. We will refund you if you were charged twice or the wrong amount, if the service was not provided because of a fault on our side, or if the law gives you a right to a refund. Contact <a href="{{ route('support') }}" class="underline">support</a> with your payment reference (shown under Fees &amp; receipts). Approved refunds go back to the original payment method.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">6. Deals between members</h2>
                <p>When you hire someone, sell to someone, or buy a product or service from another member, the agreement is between the two of you. You pay each other directly, outside SwiftKudi. That means:</p>
                <ul class="list-disc pl-6 space-y-1 mt-2">
                    <li>SwiftKudi does not hold the money, does not guarantee payment or delivery, and does not provide escrow for these deals.</li>
                    <li>You're responsible for agreeing the scope, price, timing, revisions and refunds, ideally in writing in SwiftKudi messages or the contract workroom.</li>
                    <li>Taxes and any licences your work needs are your responsibility.</li>
                    <li>If something goes wrong, try to sort it out with the other member first. You can report problems to us and we'll review them, and we may warn, restrict or remove members who break these terms. We can't force a refund or payment between members.</li>
                </ul>
                <p class="mt-2">Our <a href="{{ route('trust.safety') }}" class="underline">safety tips</a> explain how to deal with people safely, including never paying everything up front to someone new.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">7. Listings, partner listings and reviews</h2>
                <ul class="list-disc pl-6 space-y-1">
                    <li>You're responsible for what you post. Listings must be honest, legal and yours to offer, with real prices and real availability.</li>
                    <li>Some jobs and listings come from public sources. We show where they came from, but we don't verify every detail or guarantee the opportunity. Real employers never charge you to apply.</li>
                    <li>Reviews must reflect a real experience. Don't post fake reviews, pay for reviews, or pressure anyone over a review.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold">8. Balances, rewards and withdrawals</h2>
                <p>If your account shows a balance, for example from referral rewards or from before we stopped accepting wallet top-ups, it remains yours. You can withdraw it to a Nigerian bank account, subject to the minimum withdrawal amount and identity checks shown on the withdrawal page. Where an account type has a one-time activation fee taken from earnings at the first withdrawal, we show it before you confirm.</p>
                <p class="mt-2">Referral rewards are paid only under the rules on our <a href="{{ route('referrals.public') }}" class="underline">referral page</a>, once per invited member, after they pay their first SwiftKudi fee. Rewards obtained through fake accounts, self-referrals or other abuse will be cancelled.</p>
                <p class="mt-2">Experience points (XP), levels and badges are for fun and recognition only. They have no cash value and can't be exchanged or transferred.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">9. Things you must not do</h2>
                <ul class="list-disc pl-6 space-y-1">
                    <li>Scams, fraud, fake jobs, or asking anyone to pay to apply or to "unlock" work.</li>
                    <li>Impersonating anyone, or misleading people about who you are or what you offer.</li>
                    <li>Illegal, harmful, hateful, sexual or infringing content, or selling anything illegal. Rights holders can report infringement on our <a class="text-indigo-400" href="{{ route('legal.copyright') }}">Copyright and takedowns</a> page.</li>
                    <li>Harassment, threats, or sharing other people's personal information without permission.</li>
                    <li>Spam, bots, scraping, or trying to get around limits, security or payments.</li>
                    <li>Chargeback abuse or disputing a SwiftKudi payment you knowingly made.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold">10. Suspension and closing your account</h2>
                <p>We may limit, suspend or close an account, or remove content, if it breaks these terms, puts others at risk, or if the law requires it. Where it's safe and lawful we'll tell you why and give you a chance to respond. You can close your account at any time by contacting support. Closing an account doesn't cancel a balance you're owed; we'll help you withdraw it.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">11. Our responsibility to you</h2>
                <p>We work hard to keep SwiftKudi available, accurate and safe, but it is provided "as is" and we can't promise it will always be uninterrupted or error-free. We aren't responsible for what members do, say, sell or deliver, or for deals between members. To the extent the law allows, our total responsibility to you for any claim about SwiftKudi is limited to the SwiftKudi fees you paid us in the 12 months before the claim. Nothing in these terms limits any right you have that the law doesn't allow us to limit.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">12. Third-party services</h2>
                <p>SwiftKudi relies on other providers, such as Paystack for payments, Google for sign-in, and email and hosting providers. Their own terms apply when you use them.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">13. Changes to these terms</h2>
                <p>We may update these terms as SwiftKudi changes. We'll update the date at the top and, for important changes, tell you on the site or by email before they take effect. If you keep using SwiftKudi after a change takes effect, you accept the new terms.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">14. Law and disputes with SwiftKudi</h2>
                <p>These terms are governed by the laws of the Federal Republic of Nigeria. If you have a concern about SwiftKudi, please contact us first so we can try to resolve it. If we can't, disputes will be handled by the courts of Nigeria.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">15. Contact us</h2>
                <p>Questions about these terms? Reach us through our <a href="{{ route('support') }}" class="underline">support page</a>.</p>
            </section>
        </div>
    </div>
</article>
@endsection
