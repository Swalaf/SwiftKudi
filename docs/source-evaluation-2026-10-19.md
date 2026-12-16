# Marketplace source evaluation

Verified 19 October 2026. This register separates access to software from permission to republish its data. A repository's open-source license does not automatically license third-party listings collected by that software.

| Source | Classification | SwiftKudi decision | Conditions |
|---|---|---|---|
| Freehire | Verified open-source connector and dataset | Live | MIT project; preserve original employer URLs and source metadata. |
| Jobicy public API | Verified commercial/public job-board feed | Live | Name Jobicy as the source, retain its canonical listing URL, cache responsibly. The optional direct-ATS commercial API is not used. |
| Remote First Jobs RSS | Limited commercial/public RSS | Approved for a later connector | Credit and link to Remote First Jobs. Do not syndicate its feed into third-party job networks. |
| OpenStreetMap / Overpass | Verified commercial open data | Live for controlled regional imports | ODbL attribution is mandatory. Use public endpoints conservatively; worldwide bulk loading needs extracts or hosted infrastructure. |
| WooCommerce Store API | Official merchant connector | Ready, awaiting merchants | Import only from a store whose owner authorizes inclusion. The public endpoint does not grant a blanket right to republish every store. |
| USAJOBS API | Official API requiring a free key | Approved after registration | Follow the API terms and identify USAJOBS as the source. Suitable for US federal vacancies, not freelance projects. |
| Greenhouse / Lever | Official employer ATS endpoints | Approved per employer | Index jobs from employers that expose public boards, retain employer/ATS source links, and honor removals. These are employment listings. |
| Freelancer.com | Official API requiring approval/OAuth | Awaiting approval | Do not scrape. Integrate only after account/API permission and confirmation that project redistribution is allowed. |
| Upwork, Fiverr, PeoplePerHour, Guru | Official/partner access or scraping lead | Excluded until written permission | Public visibility is not permission to copy profiles, gigs, contacts, or marketplace inventory. Use affiliate or partner APIs if accepted. |
| Himalayas | Unavailable for this use | Excluded | Current terms prohibit redistribution to job boards, aggregators, and job search engines despite the API being keyless. |
| Remotive | Unavailable for this use | Excluded | Current terms prohibit scraping and commercial database redistribution; a private paid API is the compliant route. |
| Arbeitnow | Non-commercial feed | Excluded | Current site terms conflict with SwiftKudi's commercial connection-fee model. |
| Adzuna / The Muse | Licensed API | Awaiting commercial agreement | Registration and product restrictions apply; confirm pricing and permitted display before enabling. |
| Clickworker, Toloka, OneForma, Test IO, uTest | Platform/affiliate lead | Excluded from automatic import | No verified public redistribution feed for marketplace tasks. Pursue partner or affiliate approval; never copy worker profiles or gated tasks. |
| Ever Jobs, Freelancer OS, Workaholic, Project Bot, JobsCrawler, HustleBot, FreshRSS | Open-source software | Code reference only | Their software license does not license data from sites they query. Review each connector and target site's terms separately. |

## Operating rules

1. Import through official APIs, licensed feeds, merchant authorization, or open-data sources.
2. Store the source, canonical URL, reference, and last-check time for every imported record.
3. Show attribution publicly and remove or expire stale records promptly.
4. Do not copy personal profiles or contact details merely because they are visible on a public page.
5. Keep native SwiftKudi checkout/proposals separate from external records unless a provider agreement authorizes transactions.
6. Treat affiliate links as sponsored, disclose commissions, and use each network only after account approval.
7. Record source terms and re-check them before enabling a new connector.
