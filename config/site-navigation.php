<?php

/*
 * SwiftKudi's focus: work in Nigeria you can reach directly. Every listing here can be
 * contacted on SwiftKudi; nothing sends visitors to another website.
 * [route (name, or [name, parameters]), label, short description, Font Awesome icon]
 */
return [
    'find-work' => [
        'label' => 'Find work',
        'route' => 'opportunities.index',
        'icon' => 'fa-briefcase',
        'active' => ['opportunities.*', 'jobs.*', 'gigs.*', 'ai-work.*', 'customer-service.*', 'matching.*', 'personal.*'],
        'items' => [
            ['opportunities.index', 'All work', 'Jobs and gigs with a direct contact', 'fa-layer-group'],
            ['jobs.index', 'Jobs', 'Employers you can reach directly', 'fa-briefcase'],
            ['gigs.index', 'Freelance gigs', 'Projects you can propose on', 'fa-bolt'],
            ['ai-work.index', 'AI work', 'Training, evaluation and data work', 'fa-wand-magic-sparkles'],
            ['matching.start', 'Get a personal shortlist', 'Tell us your skills and state', 'fa-compass'],
        ],
    ],
    'hire' => [
        'label' => 'Hire',
        'route' => 'professionals.index',
        'icon' => 'fa-user-tie',
        'active' => ['professionals.*', 'artisans.*', 'freelancers.*', 'professional-services.*'],
        'items' => [
            [['opportunities.index', ['type' => 'hire']], 'Find help near you', 'Professionals and artisans in one list', 'fa-location-dot'],
            ['professionals.index', 'Professionals', 'Specialists you can contact', 'fa-user-tie'],
            ['artisans.index', 'Artisans & local help', 'Trades and services near you', 'fa-screwdriver-wrench'],
            ['freelancers.index', 'Member talent', 'Profiles of SwiftKudi members', 'fa-user-group'],
            ['gigs.create', 'Post a job or project', 'Get contacted by people who can do it', 'fa-pen-to-square'],
        ],
    ],
    'funding' => [
        'label' => 'Funding',
        'route' => 'funding.index',
        'icon' => 'fa-seedling',
        'active' => ['funding.*', 'scholarships.*', 'investors.*', 'vc-firms.*'],
        'items' => [
            ['funding.index', 'All funding', 'Grants, fellowships, competitions and loans', 'fa-seedling'],
            ['scholarships.index', 'Scholarships', 'Open scholarships with deadlines', 'fa-graduation-cap'],
            ['investors.index', 'Investors', 'Accelerators, angels and development banks', 'fa-handshake'],
            ['vc-firms.index', 'VC firms', 'Venture capital, African firms first', 'fa-building-columns'],
            [['funding.index', ['for' => 'startup']], 'For startups & businesses', 'Grants, accelerators and pitch competitions', 'fa-rocket'],
            [['funding.index', ['for' => 'ngo']], 'For NGOs & communities', 'Project grants and programme funding', 'fa-hand-holding-heart'],
            [['funding.index', ['for' => 'individual']], 'For students & individuals', 'Fellowships, awards and study funding', 'fa-user-graduate'],
        ],
    ],
    'earn' => [
        'label' => 'Earn more',
        'route' => 'professional-services.create',
        'icon' => 'fa-hand-holding-dollar',
        'active' => ['referrals.*', 'guides.*'],
        'items' => [
            ['professional-services.create', 'Offer a service', 'Let clients contact you directly', 'fa-hand-holding-heart'],
            ['guides.index', 'Guides', 'Get hired, avoid scams, win funding', 'fa-book-open'],
            ['referrals.public', 'Invite people', 'Referral rules and rewards', 'fa-people-arrows'],
        ],
    ],
];
