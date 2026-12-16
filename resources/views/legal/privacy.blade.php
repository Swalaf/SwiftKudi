@extends('layouts.app')
@section('title')
Privacy Policy - SwiftKudi
@endsection
@section('content')
<article class="sf-prose">

    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="mb-8">
            <a href="{{ route('home') }}" class="text-indigo-400 hover:text-indigo-300">← Back to Home</a>
            <h1 class="text-3xl font-bold mt-4">Privacy Policy</h1>
            <p class="text-gray-400 mt-2">Last updated: October 23, 2026</p>
        </div>

        <div class="space-y-6 text-gray-200 leading-7">
            <section>
                <h2 class="text-xl font-semibold">1. What SwiftKudi does</h2>
                <p>SwiftKudi is a marketplace for finding work and hiring freelancers, artisans and professionals, selling digital products and services, and discovering jobs and opportunities. This policy explains how your personal data is collected and used while you use these features.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">2. Data we collect</h2>
                <p>We may collect account information (name, email, phone), profile details such as your trade, skills, state and city, your listings, applications, messages and contracts, records of payments you make to SwiftKudi, any wallet balance and withdrawal records, referral information, and login information including Google sign-in data where used.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">3. How we use your data</h2>
                <p>Matching answers such as your goal, interests, country and optional city are kept in your session. You can explicitly save or clear them in your account. Reusable proposal notes are stored only when you select that option, and can be removed without deleting submitted applications.</p><p>We measure website use using route names, a hashed session identifier, optional member ID, selected discovery market, broad device type, referring domain and response timing. We do not store raw IP addresses, full browsing URLs, search terms or message contents in these activity events. Activity events are retained for 90 days; administrator browsing, recognised bots, and requests with Do Not Track or Global Privacy Control enabled are excluded. Selected discovery markets do not identify a visitor’s physical location.</p><p>We use your data to create and secure your account, show you relevant opportunities, people and listings, process payments for SwiftKudi services and withdrawals of your balance, send notifications you have chosen, prevent fraud, provide support, and improve SwiftKudi.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">4. Payments and financial records</h2>
                <p>Payments for SwiftKudi services and withdrawals are processed by Paystack. We never see or store your full card details. If you apply for the Verified badge, we keep only the type of ID and its last 4 characters; the ID photo and selfie are deleted as soon as we make a decision. Payments you make directly to other members happen outside SwiftKudi, so we don't receive those payment details. We store transaction references, statuses, and audit records required for reconciliation, dispute resolution, and compliance.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">5. Google sign-in</h2>
                <p>If you choose Google sign-in, we may receive your Google account identifier, name, email, and profile image. This is used only for authentication, account creation, and account linking.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">6. Cookies and sessions</h2>
                <p>We use cookies and session storage to keep you logged in, protect account access, remember preferences, and maintain secure platform behavior.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">7. Data sharing</h2>
                <p>We do not sell your personal data. We share data only with service providers needed to operate SwiftKudi (payment processors, authentication, hosting, analytics, and communications), and when legally required.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">8. Data retention</h2>
                <p>We retain account and transaction data as long as needed to provide services, maintain security logs, prevent fraud, and meet legal or financial obligations.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">9. Security</h2>
                <p>We use reasonable technical and organizational safeguards, including encrypted sensitive settings and controlled access. No online system can be guaranteed 100% secure.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">10. Your choices</h2>
                <p>You may request profile updates or account-related assistance through platform support. Some records (such as completed financial records) may be retained for legal reasons.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">11. Contact</h2>
                <p>For privacy questions, contact the SwiftKudi support/admin team through the platform contact channels.</p>
            </section>
        </div>
    </div>

</article>
@endsection
