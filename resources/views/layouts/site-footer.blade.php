{{-- Site footer: who we are, every main destination, and the safety promise. --}}
<footer class="skf">
    <div class="marketplace-container">
        <div class="skf-top">
            <div class="skf-about">
                <a href="{{ url('/') }}" class="skt-brand skf-brand" aria-label="SwiftKudi home">
                    <span class="skt-mark" aria-hidden="true"><i class="fas fa-coins"></i></span>
                    <span class="skt-word">Swift<b>Kudi</b></span>
                </a>
                <p>Jobs, gigs and funding in Nigeria you can apply to directly, and trusted people you can hire near you.</p>
                <ul class="skf-promise">
                    <li><i class="fas fa-address-card" aria-hidden="true"></i>Direct contacts where employers publish them</li>
                    <li><i class="fas fa-shield-halved" aria-hidden="true"></i>Never pay anyone to apply for a job</li>
                </ul>
                @if(config('services.play_store_url'))
                    <a href="{{ config('services.play_store_url') }}" class="skf-app" target="_blank" rel="noopener" aria-label="Get SwiftKudi on Google Play"><i class="fab fa-google-play" aria-hidden="true"></i><span><small>Get it on</small>Google Play</span></a>
                @endif
            </div>
            <nav class="skf-cols" aria-label="Footer navigation">
                <div>
                    <h2>Find work</h2>
                    <ul>
                        <li><a href="{{ route('jobs.index') }}">Jobs</a></li>
                        <li><a href="{{ route('gigs.index') }}">Freelance gigs</a></li>
                        <li><a href="{{ route('ai-work.index') }}">AI work</a></li>
                        <li><a href="{{ route('matching.start') }}">Personal shortlist</a></li>
                    </ul>
                </div>
                <div>
                    <h2>Hire</h2>
                    <ul>
                        <li><a href="{{ route('professionals.index') }}">Professionals</a></li>
                        <li><a href="{{ route('artisans.index') }}">Artisans</a></li>
                        <li><a href="{{ route('gigs.create') }}">Post a job</a></li>
                        <li><a href="{{ route('professional-services.create') }}">Offer a service</a></li>
                    </ul>
                </div>
                <div>
                    <h2>Funding</h2>
                    <ul>
                        <li><a href="{{ route('funding.index', ['for' => 'startup']) }}">For startups</a></li>
                        <li><a href="{{ route('funding.index', ['for' => 'ngo']) }}">For NGOs</a></li>
                        <li><a href="{{ route('funding.index', ['for' => 'individual']) }}">For students</a></li>
                        <li><a href="{{ route('funding.index') }}">All funding</a></li>
                        <li><a href="{{ route('scholarships.index') }}">Scholarships</a></li>
                        <li><a href="{{ route('investors.index') }}">Investors</a></li>
                        <li><a href="{{ route('vc-firms.index') }}">VC firms</a></li>
                    </ul>
                </div>
                <div>
                    <h2>SwiftKudi</h2>
                    <ul>
                        <li><a href="{{ route('reviews.index') }}">Reviews</a></li>
                        <li><a href="{{ route('guides.index') }}">Guides</a></li>
                        <li><a href="{{ route('trust.safety') }}">Safety</a></li>
                        <li><a href="{{ route('trust.payments') }}">How payments work</a></li>
                        <li><a href="{{ route('referrals.public') }}">Invite &amp; earn</a></li>
                        <li><a href="{{ route('support') }}">Support</a></li>
                        <li><a href="{{ route('app.download') }}">Android app</a></li>
                        <li><a href="{{ route('support.chat') }}">Chat with support</a></li>
                        <li><button type="button" data-alerts-open hidden class="skf-alerts">Get job &amp; funding alerts</button></li>
                    </ul>
                </div>
            </nav>
        </div>
        @if(request()->routeIs('home'))
            {{-- Directory badges: homepage only. Each directory checks its own link and image, so keep them exactly as given. --}}
            <div class="skf-featured">
                <p class="skf-featured-label">Featured on <a href="https://startupfa.me">Startup Fame</a> and more</p>
                <div class="skf-badges">
                    <a href="https://dailypings.com/p/swiftkudi" target="_blank" rel="noopener"><img src="https://dailypings.com/badge-light.svg" alt="Featured on DailyPings" width="179" height="32" loading="lazy" decoding="async"></a>
                    <a href="https://findly.tools/swiftkudi?utm_source=swiftkudi" target="_blank" rel="noopener"><img src="https://findly.tools/badges/findly-tools-badge-light.svg" alt="Featured on Findly.tools" width="175" height="55" loading="lazy" decoding="async"></a>
                    <a href="https://huzzler.so/products/vYso48UEC4/swiftkudi?utm_source=huzzler_product_website&amp;utm_medium=badge&amp;utm_campaign=free_listing" target="_blank" rel="noopener"><img src="https://huzzler.so/assets/images/embeddable-badges/featured-light.png" alt="Huzzler Embed Badge" width="159" height="55" loading="lazy" decoding="async"></a>
                    <a href="https://www.showmysites.com" target="_blank" rel="noopener"><img src="https://www.showmysites.com/static/backlink/blue_border.webp" alt="ShowMySites Badge" width="200" height="60" loading="lazy" decoding="async"></a>
                    <a href="https://startupfa.me/s/swiftkudi?utm_source=swiftkudi.com" target="_blank"><img src="https://startupfa.me/badges/featured-badge.webp" alt="SwiftKudi - Featured on Startup Fame" width="171" height="54"/></a>
                    <a href="https://twelve.tools" target="_blank" rel="noopener"><img src="https://twelve.tools/badge1-light.svg" alt="Featured on Twelve Tools" width="148" height="40" loading="lazy" decoding="async"></a>
                    <a href="https://launchnest.io/p/swiftkudi" target="_blank" rel="noopener"><img src="https://launchnest.io/badge/swiftkudi.svg?variant=featured&amp;theme=light" alt="SwiftKudi on LaunchNest" width="220" height="56" loading="lazy" decoding="async"></a>
                    <a href="https://tooldirs.com" target="_blank" rel="noopener"><img src="https://tooldirs.com/badge/badge_light.svg" alt="Featured on ToolDirs" width="200" height="54" loading="lazy" decoding="async"></a>
                    <a href="https://uno.directory" target="_blank" rel="noopener"><img src="https://uno.directory/uno-directory.svg" alt="Listed on Uno Directory" width="120" height="30" loading="lazy" decoding="async"></a>
                </div>
            </div>
        @endif
        <div class="skf-bottom">
            <p>© {{ date('Y') }} SwiftKudi · Made in Nigeria</p>
            <p><a href="{{ route('legal.terms') }}">Terms</a><a href="{{ route('legal.privacy') }}">Privacy</a><a href="{{ route('legal.copyright') }}">Copyright</a><a href="{{ route('support') }}">Contact us</a></p>
        </div>
    <p class="sm-credit" style="margin:12px 0 0;padding:0;text-align:center;font-size:13px;line-height:1.6">Built by <a style="display:inline;margin:0;padding:0;color:inherit;text-decoration:underline" href="https://swiftmynd.top" target="_blank" rel="noopener">Swiftmynd Technologies Ltd</a> · <a style="display:inline;margin:0;padding:0;color:inherit;text-decoration:underline" href="https://play.google.com/store/apps/developer?id=Deepmynd+Technologies+Ltd" target="_blank" rel="noopener">Apps</a> · <a style="display:inline;margin:0;padding:0;color:inherit;text-decoration:underline" href="https://wa.me/2347011401387" target="_blank" rel="noopener">Hire me</a></p></div>
</footer>
