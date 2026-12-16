# Email engagement: operations guide

Every email SwiftKudi sends now goes through `App\Services\EmailDelivery`. That covers notifications, account
email (through a listener) and the automated campaigns. Each email is checked against the suppression list and
the member's preferences, deduplicated, logged in `email_delivery_logs` with an honest status, and retried when
the provider fails temporarily. It uses the existing SMTP settings, scheduler and tables; no new services.

## Deploy

1. Back up the database.
2. Run `php artisan migrate --force`. The one migration, `2026_10_23_090000_extend_email_delivery_for_engagement`,
   only adds things:
   - `email_delivery_logs`: `category`, `campaign`, `is_optional`, `dedupe_key` (unique), `payload`, `next_attempt_at`
   - `notification_preferences`: `email_token`, `marketing_opt_in_at`, `last_digest_at`
   - a new `email_suppressions` table
3. Run `php artisan optimize:clear`.
4. Preview before the first real run (sends nothing):
   `runuser -u apache -- php artisan email:campaign --dry-run -v`
5. The scheduler is already running on this server (root crontab → `schedule:run` as apache), so the campaigns
   start on their own.

**First run behaviour:**
- Only members who join after the first run get a welcome email.
- Regular emails (alerts, digest, monthly) go only to members seen in the last 180 days.
- Members who have been away 7–180 days get at most one "what's new since you left" email per threshold, and only
  when there are new matching listings.

## Settings (`.env`, all optional)

| Variable | Default | Meaning |
|---|---|---|
| `EMAIL_ENGAGEMENT_ENABLED` | `true` | Switch for automated campaigns. Notifications and account email are not affected. |
| `EMAIL_ENGAGEMENT_TIMEZONE` | `Africa/Lagos` | Timezone for send times |
| `EMAIL_DEFAULT_COUNTRY` | `NG` | Market for members who haven't chosen a country |
| `EMAIL_MAX_PER_DAY` / `EMAIL_MAX_PER_WEEK` | `1` / `3` | Cap on optional emails per member |
| `EMAIL_ENGAGEMENT_BATCH` | `150` | Maximum emails per campaign run (protects the SMTP plan) |
| `EMAIL_MAX_ATTEMPTS` | `4` | Delivery attempts before a message is marked failed (back-off 15m, 1h, 4h) |
| `EMAIL_REQUIRE_VERIFIED` | `true` | Optional email only goes to verified addresses |
| `EMAIL_INACTIVE_MAX_DAYS` | `180` | Members away longer than this are not emailed |

## Campaigns (scheduled in `app/Console/Kernel.php`)

| Campaign | When | Who / what | Optional? |
|---|---|---|---|
| `welcome` | every 10 min | New members (password and Google sign-ups): next steps plus 3 current listings | no |
| `saved_reminder` | daily 07:30 | Saved jobs closing within 3 days, or just closed | yes |
| `weekly_digest` | Mon 07:45 | The week's best matches plus real platform counts and unread notifications | yes |
| `activity_digest` | daily 07:50 | Members who chose daily/weekly email: their held non-critical notifications | no (they asked for it) |
| `opportunity_alert` | daily 08:00 | New matches since the last alert, at least 3, or nothing is sent | yes |
| `setup_reminder` | daily 10:00 | Day 2 and day 7 after sign-up, only while setup is unfinished | yes |
| `inactive` | daily 11:00 | After 7 / 21 / 45 days away, only if something new matches | yes |
| `monetization` | 5th of month 12:00 | **Marketing opt-in only**: offer a service, open paid tasks, referral link, with a no-guaranteed-income note | yes |
| `email:retry` | every 15 min | Retries temporary failures; `--prune` (04:00) clears stored bodies after 30 days | |

**How the emails pick listings:**
- Listings come from the same rules as the site: `DiscoveryFeed::eligible`/`score`, `PersonalExperience::allows`
  (skills, work mode, hidden providers, no pay-to-apply listings) and the member's Matchmaker focus.
- At most two listings come from one provider.
- Nothing is invented. When there isn't enough, the email is not sent.

**Replaced:**
- `onboarding:send-reminders` used to email every member without an account type **every day** (75 people). It is
  no longer scheduled; `setup_reminder` replaces it.
- `discovery:send-personal-matches` now sends through `EmailDelivery`, so those emails are logged, capped and
  unsubscribable.

**Manual runs:**
```bash
php artisan email:campaign --dry-run -v              # who would get what; sends nothing
php artisan email:campaign opportunity_alert         # run one campaign now
php artisan email:retry
php artisan email:suppress someone@example.com --reason=complaint   # from provider bounce/complaint reports
```

## Consent and preferences

- **Transactional** email (messages, applications, contracts, payments, security) is always sent as it happens.
  It isn't capped. Hard-bounced addresses are skipped.
- **Optional** email (alerts, digest, reminders, re-engagement):
  - on by default for account holders, under the existing "Jobs & opportunities" and "Platform & system"
    categories
  - capped at 1 per day and 3 per week
  - carries one-click `List-Unsubscribe` (RFC 8058)
- **Marketing** (the monthly ways-to-earn email):
  - off by default
  - switched on only by an unticked box at sign-up, or in settings
  - the time it was switched on is stored in `notification_preferences.marketing_opt_in_at`
- **Daily/weekly digest** (Settings → Notifications → Email frequency): non-critical notifications wait for the
  digest instead of arriving one by one. Before this change the setting existed but did nothing.
- **Where members manage email:**
  - signed in: Settings → Notification preferences
  - from any email, without signing in: `/email/preferences/{token}` and `/email/unsubscribe/{token}/{category}`

Please make sure the privacy policy mentions these emails.

## Statuses in Admin → Settings → Email deliveries

| Status | Meaning |
|---|---|
| `sent` | Accepted by the SMTP provider |
| `logged` | `MAIL_MAILER=log` or `array`: written to the log, **not delivered** |
| `retrying` | Temporary provider error; retried with back-off |
| `failed` | Gave up, or a hard bounce (the address is then suppressed) |

If SMTP isn't configured, nothing is attempted (`no_provider`). If the provider reports a sending limit
("566 SMTP limit exceeded"), the current run stops and the remaining messages wait for the next run.

**Deliverability:**
- Set up SPF, DKIM and DMARC for the sending domain.
- Consider turning off **Notify admins about all activity**. It emails every admin about every member action, and
  that is what hit the SMTP limit in March.
