@extends('layouts.app')
@section('title')
Delete your account - SwiftKudi
@endsection
@section('content')
<article class="sf-prose">

    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="mb-8">
            <a href="{{ route('home') }}" class="text-indigo-400 hover:text-indigo-300">← Back to Home</a>
            <h1 class="text-3xl font-bold mt-4">Delete your SwiftKudi account</h1>
            <p class="text-gray-400 mt-2">For the SwiftKudi app (SwiftKudi: Jobs, Gigs &amp; Hire) and swiftkudi.com. Developer: Deepmynd Technologies Ltd.</p>
        </div>

        <div class="space-y-6 text-gray-200 leading-7">
            <section>
                <h2 class="text-xl font-semibold">In the SwiftKudi app</h2>
                <ol class="list-decimal pl-6 space-y-1">
                    <li>Open the app and go to the <strong>Me</strong> tab.</li>
                    <li>Scroll down and tap <strong>Delete my account</strong>.</li>
                    <li>Confirm with your password (or type DELETE if you signed up with Google).</li>
                </ol>
            </section>

            <section>
                <h2 class="text-xl font-semibold">On the website</h2>
                <ol class="list-decimal pl-6 space-y-1">
                    <li>Sign in at <a class="text-indigo-400" href="{{ route('login') }}">swiftkudi.com</a>.</li>
                    <li>Open <a class="text-indigo-400" href="{{ url('/dashboard/profile') }}">your profile settings</a>.</li>
                    <li>Choose <strong>Delete account</strong> and confirm.</li>
                </ol>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Can't sign in?</h2>
                <p>Email <a class="text-indigo-400" href="mailto:support@swiftkudi.com?subject=Delete%20my%20account">support@swiftkudi.com</a> from the email address on your account and ask us to delete it. We'll confirm it's you and delete the account within 7 days.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">What gets deleted</h2>
                <p>Deleting your account removes it straight away, together with your profile (name, email, phone, photo, skills, state and city) and your sign-in sessions on every device.</p>
                <p>Want the jobs, services, applications and messages you posted erased too? Email <a class="text-indigo-400" href="mailto:support@swiftkudi.com?subject=Erase%20my%20data">support@swiftkudi.com</a> before or after deleting, and we'll erase them within 30 days.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">What we keep</h2>
                <p>Records of payments you made to SwiftKudi (transaction reference, amount, date and status) may be kept for as long as the law and our accountants require, to settle disputes and prevent fraud. Anonymous site-usage events, which contain no raw IP addresses or message contents, are deleted after 90 days. See our <a class="text-indigo-400" href="{{ route('legal.privacy') }}">Privacy Policy</a> for details.</p>
            </section>
        </div>
    </div>
</article>
@endsection
