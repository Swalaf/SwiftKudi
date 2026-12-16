# Discovery, navigation and saves

This covers brief sections 1–4, built on the existing pages, services and design system. No front-end build is
needed: new styles live in `public/css/simple.css`, which uses the `--brand-*` tokens from `brand-system.css`.

## Navigation (every page using `layouts.app`)

The header now has four groups, defined once in `config/site-navigation.php`:
- **Find work**
- **Hire**
- **Shop**
- **Earn more** (for guests; members see **My work** and **Messages** instead)

Each group opens to the specific pages behind it, so all 15 former feature links are still one click away. Other
navigation:
- **Phones** get a fixed bottom tab bar: Home · Find work · Hire · Messages · Saved (guests: Earn · Sign in).
- **The phone menu** uses the same groups as collapsible sections.
- **The account menu** adds Saved and Wallet.

## One opportunity feed (`/opportunities`, `App\Services\OpportunityFeed`)

**What's in it:**
- jobs and freelance gigs (published within 21 days)
- member paid tasks with free slots
- reviewed external opportunities (funding, AI work and so on)

**How it's filtered:**
- Eligibility uses the existing `DiscoveryFeed::eligible` rules.
- Duplicates (same title and source) are dropped.
- The referral programme "task" is no longer shown as a paid task. Its "₦500 per completed task" really means per
  activated referral. Referrals appear as their own option.
- `/ai-work`, `/customer-service` and `/funding` are the same feed with a preset type.

**Location:**
- **Country:** chosen country → member profile → the visitor's likely country.
  - The guess comes from the browser timezone cookie `sk_tz`, the `Accept-Language` region, or a `CF-IPCountry`
    header if Cloudflare is added later.
  - The page always says "Showing Nigeria based on your browser" and can be changed.
  - Choosing "Worldwide only" is respected and never re-guessed.
- **Scope chips:** Everywhere · Near me · In {country} · Remote · Abroad.
  - The choice is remembered in the session and on the member's discovery profile.
  - "Near me" uses the member's city from their preferences or freelancer profile.

**Ranking:**
- The score combines:
  - freshness (decays over ~4 days)
  - member-posted listings first
  - featured, visible pay, and closing within 7 days
  - skill keywords from the member's preferences
- A small daily reshuffle varies the order. "Show me different ones" changes it.
- At most 2 listings come from one external source near the top, and no more than 3 of one type in a row.
- Labels: **New** (under 72 hours) and **Older listing** (over 14 days).

**Learning:**
- `discovery_impressions` stores, per visitor (`u:{id}` or an HMAC of the session id; no IP or URL):
  - how often each listing was shown (once per 30 minutes)
  - whether it was opened, via `/opportunities/open/{type}/{id}`, which redirects only to listings in the database
- Listings shown 4 or more times without a click sink. Opened ones step back to make room. Do Not Track and
  Global Privacy Control visitors aren't recorded.

**When results are thin:** "Other ways to move forward" shows real counts and links:
- paid tasks you can start now
- offer your skills
- hire help (professionals and artisans available to you)
- widen your area
- referrals, if enabled

**Performance:** the candidate set is cached for 5 minutes per filter combination. If the cache can't be written,
the page still renders without it.

## Saves (`/saved`)

- **Save button:** every feed card has one. Guests are sent to sign in.
- **Storage:** jobs keep using `job_bookmarks`, which the job board and the saved-job reminder email already read.
  Tasks, services and collected opportunities use the new `saved_listings` table.
- **One page:** `/saved` lists everything with its current status (open, closes in…, deadline passed, no longer
  available).

## Landing page and dashboard

**Landing page:**
- The hero now speaks to all three paths: "Find work, earn more or hire help in one place", with Find work /
  Hire someone / Offer your skills.
- The real listings for the visitor's country come straight after the hero.
- Removed: "Why businesses choose SwiftKudi", "Tools that drive results", the outsourcing category grid, and the
  duplicate closing call to action. Still there: how it works, the FAQ and the existing listing sections.

**Dashboard:**
- A "Get more from SwiftKudi" checklist: confirm email · choose what you want to do · set country and skills ·
  save or apply to something.
- A "Ways to earn" panel with the terms the code actually applies:
  - service commission from `ProfessionalServiceService::getCommissionRate()`
  - earner activation fee from the onboarding config
  - minimum withdrawal from `User::getMinimumWithdrawal()`
  - a no-guaranteed-income note

## Deploy

```bash
php artisan migrate --force   # 2026_10_23_100000: discovery_impressions + saved_listings (new tables only)
php artisan optimize:clear
```

## Owner decisions found while building this (not changed)

- **The activation page contradicts the gate.** Earner accounts are redirected to `/wallet/activate` on every
  dashboard visit, because the earner onboarding config requires activation (₦1,000). The activation page itself
  says "Activation is optional", and the global "compulsory activation fee" setting is off. Pick one rule and align
  the copy.
- **Three service commission settings disagree:**
  - `service_commission_rate` = 10
  - `module_services_commission` = 15
  - `professional_service_commission` = not set, so 10%. This is the one checkout actually charges.

  The admin may be editing a value that has no effect.
