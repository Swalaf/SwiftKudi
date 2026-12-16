<?php

/*
 * Practical guides at /guides/{slug}: honest, specific help for people looking for work or hiring
 * in Nigeria. Written for readers first; Google and AI assistants quote pages like these.
 * Keep facts general and true (no invented statistics), and keep SwiftKudi claims accurate.
 *
 * Each guide: title, summary (meta description), updated (Y-m-d), sections [heading, paragraphs[], list[]],
 * faq [[question, answer]], links [[label, route name, params]].
 */
return [
    'find-remote-jobs-in-nigeria' => [
        'title' => 'How to find remote jobs in Nigeria (and get replies)',
        'summary' => 'Where to look for remote jobs as a Nigerian, how to tell which ones accept applicants in Nigeria, and how to apply so employers reply.',
        'updated' => '2026-11-06',
        'sections' => [
            ['Start with jobs that accept Nigeria', [
                'Many "remote" jobs are remote only inside one country, often the US or the UK. Before you apply, look for the countries the employer accepts. Phrases like "must be based in the US", "EU only", "work authorisation required" or a fixed time zone usually mean Nigeria is not eligible.',
                'On SwiftKudi, Find work shows remote listings that are open to Nigeria first, and listings that restrict location are filtered out.',
            ], []],
            ['Where remote work for Nigerians usually comes from', [], [
                'Remote job boards that list worldwide roles (customer support, writing, design, development, data entry).',
                'Freelance gigs: shorter projects paid per task or milestone. A good way to build reviews before full-time roles.',
                'Nigerian companies with remote or hybrid teams, often in tech, media and customer service.',
                'Your own network: past clients, LinkedIn, and communities in your field.',
            ]],
            ['Apply in a way that gets replies', [
                'Short and specific wins. Two or three sentences on how you would do this job, one relevant example of past work, and your availability. Avoid copying the same long letter to every employer.',
            ], [
                'Name the employer and the role in your first line.',
                'Link one piece of real work: a portfolio page, a document or a GitHub link.',
                'State your rate or salary range if asked, and your time zone (WAT, UTC+1).',
                'Make sure your phone number and email are correct; employers often reply on WhatsApp.',
            ]],
            ['Protect yourself', [
                'Real employers do not charge you to apply, to train or to get "equipment". Never send money to get a job. See our guide on spotting job scams.',
            ], []],
        ],
        'faq' => [
            ['Can I get a remote job from Nigeria without experience?', 'Yes, but start with entry-level roles and freelance gigs (customer support, data entry, content moderation, writing) and build a small portfolio of real work. Each finished project makes the next application easier.'],
            ['How do I know a remote job accepts applicants in Nigeria?', 'Check the listing for eligible countries or regions. If it says US-only, EU-only, requires work authorisation, or a fixed time zone you cannot work, it is probably not open to you.'],
            ['Is SwiftKudi free for job seekers?', 'Yes. SwiftKudi is completely free: sign up, apply to as many jobs and gigs as you like and message employers at no cost.'],
        ],
        'links' => [['See remote jobs open to Nigeria', 'opportunities.index', ['type' => 'job']], ['Browse freelance gigs', 'gigs.index', []]],
    ],

    'avoid-job-scams-in-nigeria' => [
        'title' => 'How to spot and avoid job scams in Nigeria',
        'summary' => 'The warning signs of fake jobs and gigs, what real employers never ask for, and what to do if you think a listing is a scam.',
        'updated' => '2026-11-06',
        'sections' => [
            ['The one rule: never pay to get a job', [
                'A real employer pays you; you do not pay them. Any request for an "application fee", "training fee", "registration fee", "equipment deposit" or "processing fee" is the clearest sign of a scam.',
            ], []],
            ['Warning signs', [], [
                'The pay is far above normal for very little work ("earn ₦50,000 a day liking posts").',
                'They hire you without any interview or questions about your skills.',
                'They move you quickly to WhatsApp or Telegram and pressure you to act today.',
                'They ask for your BVN, bank login, OTP codes or card PIN.',
                'They send you money and ask you to send some back, or to buy gift cards.',
                'The email comes from a free address but claims to be a big company.',
            ]],
            ['How to check an employer', [], [
                'Search the company name with words like "scam" or "review".',
                'Check that the company has a real website and that the email domain matches it.',
                'For Nigerian businesses, you can search the company name on the CAC public search.',
                'Ask for a video call and a written offer before starting any work.',
            ]],
            ['What to do if something feels wrong', [
                'Stop replying, do not send money or personal codes, and keep screenshots. On SwiftKudi, use the report option on the listing or contact support so we can review and remove it.',
            ], []],
        ],
        'faq' => [
            ['Is it normal to pay for job training before starting?', 'No. Legitimate employers train you at their own cost. A fee to start work is a common scam.'],
            ['Someone sent me money by mistake and wants it back. What should I do?', 'Do not send anything. Contact your bank. This is a known trick using stolen or reversed payments.'],
            ['Does SwiftKudi check employers?', 'Businesses can apply for a Verified employer badge, which means SwiftKudi staff checked their registration documents by hand. Always still follow the safety steps above.'],
        ],
        'links' => [['SwiftKudi safety tips', 'trust.safety', []], ['How payments work on SwiftKudi', 'trust.payments', []]],
    ],

    'hire-an-artisan-safely' => [
        'title' => 'How to hire an artisan safely (plumber, electrician, tailor and more)',
        'summary' => 'A simple checklist for finding a reliable artisan in Nigeria, agreeing the price, and paying in a way that protects you.',
        'updated' => '2026-11-06',
        'sections' => [
            ['Find two or three options', [
                'Ask neighbours and colleagues, and search by trade and state on SwiftKudi. Comparing two or three artisans gives you a fair idea of the price and who answers clearly.',
            ], []],
            ['Before you agree', [], [
                'Look at photos of past work and any reviews.',
                'Describe the job clearly, with photos if you can, and ask for a quote that separates labour and materials.',
                'Agree the start date, how long it should take, and who buys materials.',
                'Put the agreement in a message (WhatsApp or SwiftKudi chat) so both of you have it in writing.',
            ]],
            ['Pay in a way that protects you', [], [
                'Avoid paying everything up front to someone new. A deposit for materials, then the balance when the work is done, is common and fair.',
                'Pay to an account in the artisan\'s own name and keep the receipt.',
                'Check the finished work before the final payment.',
            ]],
            ['If something goes wrong', [
                'Talk to the artisan first, with your written agreement. On SwiftKudi you can contact support about a listing. For serious problems, keep your receipts and messages.',
            ], []],
        ],
        'faq' => [
            ['How much should I pay an artisan up front?', 'For a new artisan, pay only what is needed for materials, then the balance when the job is finished and checked.'],
            ['Does SwiftKudi hold my payment?', 'No. You agree the price with the artisan and pay them directly. SwiftKudi is free and takes no fee or cut.'],
            ['What does the Verified badge mean?', 'SwiftKudi staff checked the person\'s ID by hand. It shows they are who they say, not a guarantee of their work, so still check reviews and past work.'],
        ],
        'links' => [['Find artisans near you', 'artisans.index', []], ['Find professionals', 'professionals.index', []]],
    ],

    'write-a-proposal-that-gets-replies' => [
        'title' => 'How to write a job proposal that gets replies',
        'summary' => 'A short structure for job and gig proposals that clients actually read, with an example you can adapt.',
        'updated' => '2026-11-06',
        'sections' => [
            ['Clients skim: make the first two lines count', [
                'Most clients decide in seconds. Open with the result they want, not your life story: "I can set up your online shop in 5 days, with payments working."',
            ], []],
            ['A structure that works', [], [
                'Line 1: what you will deliver and by when.',
                'Lines 2 to 3: how you will do it, in plain words.',
                'One example: a link to similar work you finished.',
                'Price and timing: a clear amount or range, and when you can start.',
                'A question: one smart question about their project shows you read it.',
            ]],
            ['Example you can adapt', [
                '"Hello Ada, I can design your bakery logo and three social media templates within 4 days. I will send two logo directions first, then refine the one you prefer. Here is a recent logo I made for a restaurant: [link]. My price is ₦40,000 including two rounds of changes, and I can start tomorrow. Do you already have brand colours you would like me to keep?"',
            ], []],
            ['Common mistakes', [], [
                'Sending the same long letter to every job.',
                'No example of past work.',
                'No price, or a price far below what the work needs.',
                'Spelling mistakes in the client\'s name.',
            ]],
        ],
        'faq' => [
            ['How long should a proposal be?', 'Usually five to eight short lines. Long proposals are often not read.'],
            ['Should I lower my price to win my first job?', 'A small discount for a first review can help, but avoid pricing so low that you cannot finish the job well.'],
            ['Can I save a proposal to reuse?', 'Yes. On SwiftKudi you can save a starting note and edit it for each job.'],
        ],
        'links' => [['Browse jobs and gigs', 'opportunities.index', []]],
    ],
];
