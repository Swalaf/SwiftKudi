<?php
// Explicit source registry: never follow arbitrary links or scrape private dashboards.
return [
 'himalayas-ng-projects'=>['name'=>'Himalayas','adapter'=>'himalayas','enabled'=>true,'publish'=>true,'interval_hours'=>24,'max_pages'=>5,'query'=>['country'=>'NG','employment_type'=>'Contractor','sort'=>'recent'],'terms'=>'https://himalayas.app/terms'],
 'himalayas-ng-jobs'=>['name'=>'Himalayas','adapter'=>'himalayas','enabled'=>true,'publish'=>true,'interval_hours'=>24,'max_pages'=>4,'query'=>['country'=>'NG','employment_type'=>'Full Time,Part Time','sort'=>'recent'],'terms'=>'https://himalayas.app/terms'],

 'wwr'=>['name'=>'We Work Remotely','adapter'=>'wwr','url'=>'https://weworkremotely.com/remote-jobs.rss',
  'enabled'=>true,'publish'=>true,'terms'=>'https://weworkremotely.com/remote-job-rss-feed','interval_hours'=>6],
 'reviewed-funding'=>['name'=>'Official programme notices','adapter'=>'editorial','enabled'=>true,'publish'=>false,
  'interval_hours'=>6,'entries'=>require __DIR__.'/reviewed-opportunities.php'],
 'welo-nigeria'=>['name'=>'Welo Global · Nigeria','employer'=>'Welo Global','adapter'=>'lever','url'=>'https://api.lever.co/v0/postings/weloglobal',
  'query'=>['location'=>'Nigeria'],'enabled'=>true,'publish'=>false,'terms'=>'https://github.com/lever/postings-api','interval_hours'=>6],
 'welo-worldwide'=>['name'=>'Welo Global · Worldwide','employer'=>'Welo Global','adapter'=>'lever','url'=>'https://api.lever.co/v0/postings/weloglobal',
  'query'=>['location'=>'Remote, Worldwide'],'enabled'=>true,'publish'=>false,'terms'=>'https://github.com/lever/postings-api','interval_hours'=>6],
 'jobicy'=>['name'=>'Jobicy','adapter'=>'jobicy','url'=>'https://jobicy.com/api/jobs','enabled'=>true,'publish'=>true,
  'terms'=>'https://github.com/Jobicy/remote-jobs-api','interval_hours'=>6],
 'remoteok'=>['name'=>'Remote OK','adapter'=>'remoteok','url'=>'https://remoteok.com/api','enabled'=>true,'publish'=>true,
  'terms'=>'https://remoteok.featurebase.app/help/articles/3140840-is-there-an-api-or-rssjson-feed-of-remote-jobs','interval_hours'=>6],
 // RSS headlines enter internal research only until reuse and eligibility are reviewed.
 'hn-projects'=>['name'=>'Hacker News freelance requests','adapter'=>'hn','url'=>'https://hn.algolia.com/api/v1/search_by_date',
  'enabled'=>true,'publish'=>false,'terms'=>'https://hn.algolia.com/api','interval_hours'=>6],
 'github-bounties'=>['name'=>'GitHub public bounty issues','adapter'=>'github','url'=>'https://api.github.com/search/issues',
  'enabled'=>true,'publish'=>false,'terms'=>'https://docs.github.com/en/rest/search/search#search-issues-and-pull-requests','interval_hours'=>6],
 // Off: Bluesky's search API now refuses logged-out requests (HTTP 403); it needs an account to work again.
 'bluesky'=>['name'=>'Bluesky public hiring posts','adapter'=>'bluesky','url'=>'https://public.api.bsky.app/xrpc/app.bsky.feed.searchPosts',
  'enabled'=>false,'publish'=>false,'terms'=>'https://bsky.social/about/support/tos','interval_hours'=>6],
 'ofa'=>['name'=>'Opportunities for Africans','adapter'=>'rss','url'=>'https://www.opportunitiesforafricans.com/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://www.opportunitiesforafricans.com/privacy-policy/','interval_hours'=>6,'max_pages'=>8],
 'opportunitydesk'=>['name'=>'Opportunity Desk','adapter'=>'rss','url'=>'https://opportunitydesk.org/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://opportunitydesk.org','interval_hours'=>6,'max_pages'=>8],
 // NGO and community grants. Off: the site refuses automated visitors its robots.txt (HTTP 403),
 // so its collection rules can't be checked. Only Nigeria/Africa/worldwide calls would be listed.
 'fundsforngos'=>['name'=>'fundsforNGOs','adapter'=>'rss','url'=>'https://www.fundsforngos.org/feed/',
  'enabled'=>false,'publish'=>false,'kind'=>'funding','terms'=>'https://www.fundsforngos.org/robots.txt','interval_hours'=>12],
 // Worldwide funding (Nov 2026). Each feed's robots.txt allows /feed/; posts are read once each,
 // only on the same site, with the site's crawl delay. Sites with long crawl delays: feed only.
 'scholars4dev'=>['name'=>'Scholars4Dev','adapter'=>'rss','url'=>'https://www.scholars4dev.com/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://www.scholars4dev.com/robots.txt','interval_hours'=>12,'max_pages'=>5],
 // Off: its feed is interviews and articles, not open calls (checked 16 Nov 2026).
 'profellow'=>['name'=>'ProFellow','adapter'=>'rss','url'=>'https://www.profellow.com/feed/',
  'enabled'=>false,'publish'=>false,'kind'=>'funding','terms'=>'https://www.profellow.com/robots.txt','interval_hours'=>12,'max_pages'=>5],
 'opportunitiescircle'=>['name'=>'Opportunities Circle','adapter'=>'rss','url'=>'https://www.opportunitiescircle.com/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://www.opportunitiescircle.com/robots.txt','interval_hours'=>12,'max_pages'=>5],
 'opportunitiescorners'=>['name'=>'Opportunities Corners','adapter'=>'rss','url'=>'https://opportunitiescorners.com/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://opportunitiescorners.com/robots.txt','interval_hours'=>12,'max_pages'=>5],
 'mladiinfo'=>['name'=>'Mladiinfo','adapter'=>'rss','url'=>'https://mladiinfo.eu/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://mladiinfo.eu/robots.txt','interval_hours'=>24,'max_pages'=>2,'crawl_delay'=>20,'max_posts'=>10],
 // Off: 5 items a day without deadlines, and a 60-second crawl delay makes reading posts impractical.
 'studyabroadnations'=>['name'=>'Study Abroad Nations','adapter'=>'rss','url'=>'https://studyabroadnations.com/feed/',
  'enabled'=>false,'publish'=>false,'kind'=>'funding','terms'=>'https://studyabroadnations.com/robots.txt','interval_hours'=>24,'max_pages'=>1,'crawl_delay'=>60],
 // Scholarship category feeds of two sites above: more scholarships than their front feeds carry.
 'ofa-scholarships'=>['name'=>'Opportunities for Africans','adapter'=>'rss','url'=>'https://www.opportunitiesforafricans.com/category/scholarships/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://www.opportunitiesforafricans.com/privacy-policy/','interval_hours'=>12,'max_pages'=>5],
 'circle-scholarships'=>['name'=>'Opportunities Circle','adapter'=>'rss','url'=>'https://www.opportunitiescircle.com/scholarships/feed/',
  'enabled'=>true,'publish'=>false,'kind'=>'funding','terms'=>'https://www.opportunitiescircle.com/robots.txt','interval_hours'=>12,'max_pages'=>5],
 // Official public grant databases.
 'grants-gov'=>['name'=>'Grants.gov','adapter'=>'grantsgov','enabled'=>true,'publish'=>false,'kind'=>'funding',
  'terms'=>'https://www.grants.gov/api','interval_hours'=>24,'max_details'=>200],
 'eu-funding'=>['name'=>'EU Funding & Tenders','adapter'=>'eufunding','enabled'=>true,'publish'=>false,'kind'=>'funding',
  'terms'=>'https://ec.europa.eu/info/funding-tenders/opportunities/portal/screen/support/apis','interval_hours'=>24],
];
