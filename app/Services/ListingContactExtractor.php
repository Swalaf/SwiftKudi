<?php

namespace App\Services;

use App\Models\SystemSetting;

/**
 * Finds the business contact a poster published inside their own listing text
 * (email, WhatsApp, phone) so members can reach them from SwiftKudi directly.
 */
class ListingContactExtractor
{
    private const IGNORED_EMAIL = '/^(no-?reply|donotreply|do-not-reply|example|test|privacy|abuse|postmaster|unsubscribe)@|@(example\.(com|org)|sentry\.io|domain\.com|email\.com)$/i';

    public static function contactOnly(): bool
    {
        return SystemSetting::getBool('feed_contact_only', true);
    }

    /**
     * Work listings (jobs, gigs, AI and customer-service work) without a published contact may still be
     * shown: members sign in, then open the original listing. Services, products and funding are unaffected.
     */
    public static function jobsLinkOut(): bool
    {
        return SystemSetting::getBool('jobs_link_out', true);
    }

    /** True when a work listing must have a business contact to be shown. */
    public static function jobsNeedContact(): bool
    {
        return self::contactOnly() && !self::jobsLinkOut();
    }

    /**
     * Removes emails, phone numbers and WhatsApp links from listing text, so the poster's contact is
     * only reachable through SwiftKudi's contact button.
     */
    public static function redact(string $text): string
    {
        $hidden = '[contact hidden: use "Get employer contact"]';
        $text = preg_replace('#(?:https?://)?(?:wa\.me|api\.whatsapp\.com|chat\.whatsapp\.com)/\S+#i', $hidden, $text);
        $text = preg_replace('/mailto:\S+/i', $hidden, $text);
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $hidden, $text);
        // Numbers labelled as a phone, line or WhatsApp, even short landlines.
        $text = preg_replace('/((?:phone|tel|call|mobile|whats\s*app|line)[^0-9+\n]{0,15})\+?\d[\d\s().-]{5,20}\d/i', '$1' . $hidden, $text);
        // Phone numbers: 10 to 15 digits with optional +, spaces, dots, dashes or brackets. Dates and prices have fewer digits.
        $text = preg_replace_callback('/(?<![\w.+])\+?\(?\d[\d\s().-]{8,22}\d(?![\w])/', function ($m) use ($hidden) {
            $digits = strlen(preg_replace('/\D/', '', $m[0]));
            return $digits >= 10 && $digits <= 15 && !preg_match('/^\d{4}\s*[-\/.]\s*\d{4}$/', trim($m[0])) ? $hidden : $m[0];
        }, $text);
        return preg_replace('/(?:\[contact hidden: use "Get employer contact"\][\s,;\/or]*){2,}/i', $hidden . ' ', $text);
    }

    /** @return array{contact_email?: string, contact_phone?: string, contact_whatsapp?: string} */
    public function extract(?string $text): array
    {
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $found = [];

        if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $emails)) {
            foreach ($emails[0] as $email) {
                $email = strtolower(rtrim($email, '.'));
                if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match(self::IGNORED_EMAIL, $email)) {
                    $found['contact_email'] = $email;
                    break;
                }
            }
        }

        if (preg_match('#wa\.me/(\+?\d{7,15})#i', $text, $m)
            || preg_match('/whats\s*app[^0-9+]{0,25}(\+?\d[\d\s().-]{6,20}\d)/i', $text, $m)) {
            $found['contact_whatsapp'] = $this->tidy($m[1]);
        }

        if (preg_match('/(?:phone|tel|call|mobile)[^0-9+]{0,15}(\+?\d[\d\s().-]{6,20}\d)/i', $text, $m)
            || preg_match('/(?<![\d])((?:\+234|0)[789][01]\d[\s-]?\d{3}[\s-]?\d{4})(?![\d])/', $text, $m)) {
            $found['contact_phone'] = $this->tidy($m[1]);
        }

        return array_filter($found, fn ($value) => $value !== null && $value !== '');
    }

    /** Merge found contacts into a listing's metadata; returns null when nothing usable was found. */
    public function enrich(array $metadata, ?string $text): ?array
    {
        // Structured map tags (OpenStreetMap) come first; the listing text fills any gaps.
        $found = $this->fromTags($metadata['osm_tags'] ?? []) + $this->extract($text);
        if (!$found) {
            return null;
        }

        return array_merge($metadata, $found, [
            'contact_policy' => 'public_business_contact',
            'contact_source' => 'listing_text',
        ]);
    }

    /** @return array{contact_email?: string, contact_phone?: string, contact_whatsapp?: string} */
    public function fromTags(array $tags): array
    {
        $pick = function (array $keys) use ($tags) {
            foreach ($keys as $key) {
                if (!empty($tags[$key]) && is_string($tags[$key])) {
                    return trim(explode(';', $tags[$key])[0]);
                }
            }
            return null;
        };
        $email = $pick(['contact:email', 'email']);
        $phone = $pick(['contact:phone', 'phone', 'contact:mobile', 'mobile']);
        $whatsapp = $pick(['contact:whatsapp', 'whatsapp']);

        return array_filter([
            'contact_email' => $email && filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match(self::IGNORED_EMAIL, $email) ? strtolower($email) : null,
            'contact_phone' => $phone ? $this->tidy($phone) : null,
            'contact_whatsapp' => $whatsapp ? $this->tidy($whatsapp) : null,
        ]);
    }

    private function tidy(string $number): ?string
    {
        $clean = trim(preg_replace('/[^\d+ ]/', '', $number));
        $digits = preg_replace('/\D/', '', $clean);

        return strlen($digits) >= 7 && strlen($digits) <= 15 ? $clean : null;
    }
}
