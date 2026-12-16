<?php

/*
 * Funding on SwiftKudi: grants, fellowships, scholarships, competitions and accelerators for
 * startups, NGOs and individuals. Each listing gets practical "how to apply" and "how to get
 * picked" guidance for its kind. Guidance is general and honest: no invented success rates.
 */
return [
    // Who it is for. First match wins; checked against the title and summary.
    'audiences' => [
        'startup' => ['label' => 'Startups & businesses', 'words' => ['startup', 'start-up', 'founder', 'entrepreneur', 'venture', 'business', 'sme', 'accelerator', 'incubat', 'investment readiness', 'pitch']],
        'ngo' => ['label' => 'NGOs & communities', 'words' => ['ngo', 'nonprofit', 'non-profit', 'civil society', 'cso', 'community-based', 'community organisation', 'community organization', 'charity', 'foundation grant']],
        'individual' => ['label' => 'Students & individuals', 'words' => []], // everything else
    ],

    // What kind of funding. First match wins.
    'types' => [
        'scholarship' => ['label' => 'Scholarship', 'words' => ['scholarship', 'bursary', 'doctoral', 'phd', "master's", 'masters', 'tuition']],
        'accelerator' => ['label' => 'Accelerator', 'words' => ['accelerator', 'incubat', 'readiness', 'bootcamp']],
        'competition' => ['label' => 'Competition / prize', 'words' => ['competition', 'challenge', 'prize', 'award', 'contest', ' cup']],
        'grant' => ['label' => 'Grant', 'words' => ['grant', ' fund ', ' fund 20']],
        'fellowship' => ['label' => 'Fellowship / programme', 'words' => ['fellowship', 'fellows', 'fellow ', 'residency', 'leaders', 'leadership', 'programme', 'program', 'academy', 'course', 'forum']],
    ],

    // Notices that are not one funding opportunity: roundups, articles, calls for judges.
    // Sources whose calls are often for one country: list only when Nigeria/Africa/worldwide is named.
    'strict_sources' => ['fundsforngos'],

    'skip_title' => '/^\s*\d+\s.*(currently open|opportunities)|^how to |\bways to\b|\btips\b|\bsteps\b|call for (judges|mentees)|hot job|\binternships?\b|summer school|\bvacanc|sample grant proposal|^fundsforngos/i',

    // Programmes only for other countries' citizens. Kept out unless Nigeria/Africa/worldwide is named.
    'other_country' => '/\b(kenyan?s?|uganda\w*|ghana\w*|rwanda\w*|tanzania\w*|ethiopia\w*|egypt\w*|morocc\w*|zambia\w*|zimbabwe\w*|malawi\w*|cameroon\w*|south africa\w*|east africa\w*|horn of africa|indian?s?|pakistan\w*|philippines|filipinos?|asean|in the usa|u\.s\. (citizens|residents)|canadians?|europeans? only|latin america\w*|asia[- ]pacific|caribbean|middle east\w*|in the eu)\b/i',
    'open_to_us' => '/\b(nigeria\w*|pan-african|across africa|african countries|worldwide|global|all countries|developing countries|global south)\b/i',

    'how_to_apply' => [
        'grant' => [
            'Read the eligibility rules twice: country, organisation type, age of the business or NGO, and what costs the grant can pay for.',
            'Prepare the usual documents early: registration certificate (CAC for Nigerian businesses and NGOs), a short budget, and bank details in the organisation\'s name.',
            'Write a one-page project summary: the problem, what you will do, who benefits, how much it costs and how you will show results.',
            'Submit on the funder\'s official application page before the deadline (aim for 3 days early; portals slow down at the end).',
            'Save your confirmation email and note when results are expected.',
        ],
        'fellowship' => [
            'Check the eligibility rules: age limit, nationality, education and work experience.',
            'Update your CV to one or two pages, focused on the experience this programme asks for.',
            'Draft the essays or personal statement early and get one person to read them.',
            'Ask your referees at least two weeks before the deadline and send them the programme description.',
            'Submit on the programme\'s official application page and keep the confirmation.',
        ],
        'scholarship' => [
            'Confirm you meet the requirements: course level, grades, nationality and admission status.',
            'Gather documents: transcripts, certificates, international passport, and English test results if asked.',
            'Write a personal statement that links your goals, the course, and what you will do back home.',
            'Request reference letters early from lecturers or employers who know your work.',
            'Apply on the official scholarship page before the deadline and keep copies of everything you submit.',
        ],
        'competition' => [
            'Check who can enter: stage of the startup or project, age limit, team size and country.',
            'Prepare a short pitch: problem, solution, traction so far, team, and what you will do with the prize.',
            'Record a clear 2-minute video if asked; good sound matters more than fancy editing.',
            'Submit on the official competition page before the deadline.',
            'Follow the organiser for shortlist and pitch-day announcements.',
        ],
        'accelerator' => [
            'Check the stage they want (idea, prototype, revenue) and the sector focus.',
            'Prepare your basics: one-line description, pitch deck (10 slides), traction numbers and team bios.',
            'Be clear about what you need: mentorship, investment, market access or all three.',
            'Apply on the programme\'s official page before the deadline.',
            'Be ready for an interview; practise explaining your business in two minutes.',
        ],
    ],

    'get_picked' => [
        'grant' => [
            'Fit beats polish: show clearly how your work matches the funder\'s stated goals, using their own words.',
            'Be specific: "train 120 women tailors in Kano over 6 months" is stronger than "empower women".',
            'Show a realistic budget that adds up, and say what you already have (volunteers, space, partners).',
            'Explain how you will measure results and report back.',
            'Include proof you can deliver: past projects, photos, partner letters.',
        ],
        'fellowship' => [
            'Tell one strong story about something you did and what changed because of it.',
            'Show why this programme, why now, and what you will do with it afterwards.',
            'Use referees who can give concrete examples of your work, not just big titles.',
            'Keep essays within the word limit and answer exactly what is asked.',
            'Apply early; some programmes review applications as they arrive.',
        ],
        'scholarship' => [
            'Make your personal statement specific to this scholarship, not a general letter.',
            'Show leadership or community impact, even small and local, with results.',
            'Explain clearly how the course connects to your plans in Nigeria or Africa.',
            'Double-check every document; missing papers are a common reason for rejection.',
            'Apply to several scholarships at once; it is normal to need more than one try.',
        ],
        'competition' => [
            'Lead with the problem and real users: numbers, quotes or pilots beat big promises.',
            'Show your team can deliver: relevant skills and who does what.',
            'Keep the pitch simple; judges see many entries in a short time.',
            'Show traction, however early: sign-ups, sales, a working prototype.',
            'Ask past winners or mentors to review your pitch before you submit.',
        ],
        'accelerator' => [
            'Show momentum: what you achieved in the last 3 to 6 months.',
            'Know your numbers: customers, revenue, costs and what you need.',
            'Show you are coachable: say what you want to learn and from whom.',
            'Have a committed founding team, not a solo idea.',
            'Explain why this specific programme fits your stage and sector.',
        ],
    ],

    // Who can apply, shown as a tag and a filter. "Open to Nigerians" groups the first three.
    'regions' => [
        'nigeria' => 'Open to Nigerians',
        'africa' => 'Open to Africans',
        'worldwide' => 'Open worldwide',
        'international' => 'International · check eligibility',
        'us' => 'United States',
        'eu' => 'EU programme',
        'other' => 'Specific countries',
    ],
    'where' => [
        'nigerians' => ['label' => 'Open to Nigerians', 'regions' => ['nigeria', 'africa', 'worldwide']],
        'international' => ['label' => 'International', 'regions' => ['international']],
        'us' => ['label' => 'United States', 'regions' => ['us']],
        'eu' => ['label' => 'European Union', 'regions' => ['eu']],
        'other' => ['label' => 'Specific countries', 'regions' => ['other']],
    ],

    // Safety note shown on every funding page.
    'safety' => 'Real funders do not charge an application fee to receive a grant. Never pay anyone who promises to "guarantee" funding.',
];
