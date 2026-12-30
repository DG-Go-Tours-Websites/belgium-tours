<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The two consent wordings shown on every form and stored with every enquiry:
 * 1) Terms and Privacy (required), 2) SMS messages (optional).
 * The templates live in config/gotour.php; the company name comes from settings.
 */
class Consent
{
    public static function company(): string
    {
        return (string) Setting::get('legal_company_name', Setting::get('brand_name', config('app.name')));
    }

    /** Exact plain text of checkbox 1 (what we store as evidence). */
    public static function text(): string
    {
        return self::plain(config('gotour.consent_template'));
    }

    /** Exact plain text of checkbox 2, the SMS consent. */
    public static function smsText(): string
    {
        return self::plain(config('gotour.sms_consent_template'));
    }

    /** Checkbox 1 wording with the two policy names as links that open in a new tab. */
    public static function html(): string
    {
        return self::linked(config('gotour.consent_template'));
    }

    /** Checkbox 2 wording with the two policy names as links that open in a new tab. */
    public static function smsHtml(): string
    {
        return self::linked(config('gotour.sms_consent_template'));
    }

    private static function plain(string $template): string
    {
        $t = str_replace('{company}', self::company(), $template);

        return str_replace(['[[', ']]'], '', $t);
    }

    private static function linked(string $template): string
    {
        $t = str_replace('{company}', e(self::company()), e($template));

        $terms = '<a href="'.e(route('terms')).'" target="_blank" rel="noopener" aria-label="Terms and Conditions (opens in a new tab)" class="underline decoration-amber decoration-2 underline-offset-2 font-semibold">Terms and Conditions</a>';
        $privacy = '<a href="'.e(route('privacy')).'" target="_blank" rel="noopener" aria-label="Privacy Policy (opens in a new tab)" class="underline decoration-amber decoration-2 underline-offset-2 font-semibold">Privacy Policy</a>';

        $t = str_replace('[[Terms and Conditions]]', $terms, $t);

        return str_replace('[[Privacy Policy]]', $privacy, $t);
    }
}
