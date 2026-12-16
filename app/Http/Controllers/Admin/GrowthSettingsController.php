<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * One page for the money and growth switches, so the owner can change them without a developer.
 */
class GrowthSettingsController extends Controller
{
    /** key => [label, help, type, default, group, type stored, options] */
    public const FIELDS = [
        'activation_timing' => ['Earner activation', 'When the one-time earner activation fee is taken.', 'select', 'withdrawal', 'growth', 'text', ['withdrawal' => 'From earnings at the first withdrawal (recommended)', 'upfront' => 'Before using the site']],
        'feature_access_mode' => ['Feature access', 'Whether members pay to unlock features.', 'select', 'open', 'growth', 'text', ['open' => 'Open: no unlock fees (recommended)', 'paid' => 'Paid feature unlocks']],
        'onboarding_gate_mode' => ['Setup steps', 'What happens when a member has not finished setup (first task, profile, product).', 'select', 'soft', 'growth', 'text', ['soft' => 'Reminder bar, members can look around (recommended)', 'hard' => 'Block the site until done']],
        'pass_enabled' => ['SwiftKudi Pass on sale', 'Offer the Pass when members reach their free monthly allowance.', 'boolean', 'true', 'growth', 'boolean', null],
        'pass_price' => ['Pass price (₦)', 'Charged from the wallet.', 'number', 500, 'growth', 'number', null],
        'pass_days' => ['Pass length (days)', '', 'number', 30, 'growth', 'number', null],
        'pass_week_enabled' => ['Weekly Pass on sale', 'A short, cheap Pass option shown next to the monthly one.', 'boolean', 'true', 'growth', 'boolean', null],
        'pass_week_price' => ['Weekly Pass price (₦)', '', 'number', 200, 'growth', 'number', null],
        'pass_week_days' => ['Weekly Pass length (days)', '', 'number', 7, 'growth', 'number', null],
        'verified_badge_price' => ['Verified badge review fee (₦)', 'One-time. 0 makes verification free. One free retry after a rejection.', 'number', 1000, 'growth', 'number', null],
        'free_boost_slots' => ['Free first Boosts (launch offer)', 'How many members get their first Starter Boost free. 0 turns the offer off.', 'number', 100, 'growth', 'number', null],
        'pass_free_applications' => ['Free applications per month', 'Before the ₦200 unlock is offered on the button.', 'number', 1, 'growth', 'number', null],
        'pass_free_contacts' => ['Free new conversations per month', 'Includes opening a listing\'s contact details. Replies are always free.', 'number', 1, 'growth', 'number', null],
        'pass_free_job_posts' => ['Free job posts per month', '', 'number', 1, 'growth', 'number', null],
        'employer_post_price' => ['Extra job post (₦)', 'After the free post each month. 0 lets the Pass cover job posts instead.', 'number', 1000, 'growth', 'number', null],
        'urgent_tag_price' => ['"Urgent hiring" tag (₦)', 'Marks a job Urgent and lists it first. 0 turns it off.', 'number', 500, 'growth', 'number', null],
        'urgent_tag_days' => ['Urgent tag length (days)', '', 'number', 7, 'growth', 'number', null],
        'applicant_free_contacts' => ['Applicant contacts shown free', 'Per job, the first applicants whose phone and email the employer sees.', 'number', 3, 'growth', 'number', null],
        'applicant_unlock_price' => ['Unlock all applicant contacts (₦)', 'Per job. 0 shows every applicant\'s contacts free.', 'number', 1000, 'growth', 'number', null],
        'business_plan_price' => ['Business plan price (₦)', 'Job posts plus every applicant\'s contacts. 0 turns it off.', 'number', 10000, 'growth', 'number', null],
        'business_plan_days' => ['Business plan length (days)', '', 'number', 30, 'growth', 'number', null],
        'business_plan_posts' => ['Job posts in the Business plan', '', 'number', 10, 'growth', 'number', null],
        'state_feature_price' => ['"Featured in your state" (₦)', 'Providers shown first in their state. 0 turns it off.', 'number', 1000, 'growth', 'number', null],
        'state_feature_days' => ['Featured length (days)', '', 'number', 30, 'growth', 'number', null],
        'employer_verify_price' => ['Verified employer review fee (₦)', 'One-time. 0 makes it free.', 'number', 2000, 'growth', 'number', null],
        'hire_fee_percent' => ['Hiring fee (%)', 'Paid to SwiftKudi by the client when hiring from a job post. 0 turns it off.', 'number', 5, 'growth', 'number', null],
        'hire_fee_min' => ['Hiring fee minimum (₦)', '', 'number', 500, 'growth', 'number', null],
        'hire_fee_max' => ['Hiring fee maximum (₦)', '0 means no maximum.', 'number', 20000, 'growth', 'number', null],
        'gig_commission_rate' => ['Gig commission (%), escrow mode only', 'Only used if escrow payments are switched back on. Taken when a milestone is paid.', 'number', 10, 'growth', 'number', null],
        'escrow_auto_release_days' => ['Auto-release after (days), escrow mode only', 'Only used if escrow payments are switched back on.', 'number', 7, 'escrow', 'number', null],
        'referral_bonus_amount' => ['Referral reward (₦)', 'Paid once, after the invited member pays their first fee, never more than that fee.', 'number', 300, 'referral', 'number', null],
        'feed_contact_only' => ['Crawled listings: direct contact only', 'Show partner listings only when they include an email, phone or WhatsApp. Members never leave SwiftKudi.', 'boolean', 'true', 'growth', 'boolean', null],
        'google_site_verification' => ['Google Search Console code', 'Paste the HTML tag or just the code from Search Console → Settings → Ownership verification → HTML tag.', 'text', '', 'seo', 'text', null],
        'mandatory_task_creation_enabled' => ['Task gate', 'Workers must post a task before they are paid for approved work.', 'boolean', 'false', 'task-gate', 'boolean', null],
    ];

    public function edit()
    {
        $values = [];
        foreach (self::FIELDS as $key => $field) {
            $values[$key] = SystemSetting::get($key, $field[3]);
        }

        return view('admin.growth-settings', ['fields' => self::FIELDS, 'values' => $values]);
    }

    public function update(Request $request)
    {
        $rules = [];
        foreach (self::FIELDS as $key => $field) {
            $rules[$key] = match ($field[2]) {
                'number' => 'sometimes|required|numeric|min:0|max:1000000',
                'select' => 'required|in:' . implode(',', array_keys($field[6])),
                'text' => 'nullable|string|max:300',
                default => 'nullable',
            };
        }
        $data = $request->validate($rules);

        foreach (self::FIELDS as $key => $field) {
            if ($field[2] === 'number' && !array_key_exists($key, $data)) {
                continue; // a form without this field (e.g. an older page) keeps the saved value
            }
            $value = $field[2] === 'boolean' ? ($request->boolean($key) ? 'true' : 'false') : ($data[$key] ?? '');
            if ($key === 'google_site_verification' && preg_match('/content=["\']([^"\']+)["\']/', (string) $value, $m)) {
                $value = $m[1]; // accept the whole <meta> tag Google shows
            }
            if ($key === 'google_site_verification') {
                $value = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $value);
            }
            SystemSetting::set($key, $value, $field[4], $field[5]);
        }
        // Keep the legacy task-gate key in step with the canonical one.
        SystemSetting::set('compulsory_task_creation_before_earning', $request->boolean('mandatory_task_creation_enabled') ? 'true' : 'false', 'general', 'boolean');
        Cache::flush();

        return back()->with('success', 'Growth and money settings saved.');
    }

    public function run(Request $request)
    {
        $action = $request->validate(['action' => 'required|in:extract,dismiss'])['action'];
        Artisan::call('feeds:extract-contacts', $action === 'dismiss' ? ['--dismiss-queue' => true] : []);
        Cache::flush();

        return back()->with('success', trim(Artisan::output()) ?: 'Done.');
    }
}
