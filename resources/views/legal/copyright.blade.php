@extends('layouts.app')
@section('title', 'Copyright and takedowns | SwiftKudi')
@section('meta_description', 'How to report content on SwiftKudi that infringes your copyright or trademark, and how we handle takedown notices and counter-notices.')
@section('canonical', route('legal.copyright'))
@section('content')
<article class="sf-prose">

    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="mb-8">
            <a href="{{ route('home') }}" class="text-indigo-400 hover:text-indigo-300">← Back to Home</a>
            <h1 class="text-3xl font-bold mt-4">Copyright and takedowns</h1>
            <p class="text-gray-400 mt-2">SwiftKudi (swiftkudi.com and the SwiftKudi app) is run by Deepmynd Technologies Ltd. We respect the rights of creators and brand owners and remove infringing material quickly.</p>
        </div>

        <div class="space-y-6 text-gray-200 leading-7">
            <section>
                <h2 class="text-xl font-semibold">Report infringing content</h2>
                <p>Email <a class="text-indigo-400" href="mailto:support@swiftkudi.com?subject=Copyright%20notice">support@swiftkudi.com</a> with the subject "Copyright notice". Please include:</p>
                <ol class="list-decimal pl-6 space-y-1">
                    <li>The work you own (or represent) and, if it is online, where it can be found.</li>
                    <li>The exact SwiftKudi web address(es) of the material you want removed.</li>
                    <li>Your name, organisation, postal address, phone number and email.</li>
                    <li>A statement that you believe in good faith that the use is not authorised by the owner, its agent or the law.</li>
                    <li>A statement that the information is accurate and, under penalty of perjury, that you are the owner or authorised to act for the owner.</li>
                    <li>Your physical or electronic signature. Agents should attach their letter of authorisation.</li>
                </ol>
            </section>

            <section>
                <h2 class="text-xl font-semibold">What we do</h2>
                <ul class="list-disc pl-6 space-y-1">
                    <li>We review complete notices promptly, usually within two working days, and remove or disable the material when the notice is valid.</li>
                    <li>We tell the member who posted it, where there is one, and send them a copy of the notice.</li>
                    <li>Listings we collect from public job boards and funding sources show only a short summary with credit to the source. If you publish one of those sources and want your listings removed, tell us and we will remove them and stop collecting them.</li>
                    <li>Members who repeatedly post infringing material lose their account.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Counter-notice</h2>
                <p>If your content was removed and you believe that was a mistake or that you have the right to use it, email <a class="text-indigo-400" href="mailto:support@swiftkudi.com?subject=Counter-notice">support@swiftkudi.com</a> with the subject "Counter-notice". Include the removed material and where it appeared, your contact details, a statement under penalty of perjury that you believe it was removed by mistake or misidentification, your consent to the jurisdiction of the courts where you live (or, outside the United States, any place where SwiftKudi may be found), and your signature. We pass it to the person who complained and may restore the material unless they tell us they have started legal action.</p>
            </section>

            <section>
                <h2 class="text-xl font-semibold">Trademarks and other concerns</h2>
                <p>For trademark, impersonation or privacy concerns, use the same address and describe the problem and the SwiftKudi web addresses involved. False or abusive notices may be ignored.</p>
            </section>

            <p class="text-sm text-gray-400">Last updated 17 November 2026. See also our <a class="text-indigo-400" href="{{ route('legal.terms') }}">Terms</a> and <a class="text-indigo-400" href="{{ route('legal.privacy') }}">Privacy policy</a>.</p>
        </div>
    </div>
</article>
@endsection
