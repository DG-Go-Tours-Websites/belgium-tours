<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Package;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Every form shares one validation: broken emails and impossible phone numbers are refused, real ones still go through. */
class EmailAndPhoneValidationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return $over + [
            'form_name' => 'contact', 'first_name' => 'Ann', 'last_name' => 'Lee', 'email' => 'ann@example.com', 'country' => 'US',
            'phone' => '+12125551234', 'consent' => '1', 'g-recaptcha-response' => 'token',
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['www.google.com/recaptcha/*' => Http::response(['success' => true])]);
    }

    public static function badEmails(): array
    {
        return array_map(fn ($e) => [$e], [
            'ann@example', 'ann@localhost', 'ann@example.c', 'ann@@example.com', 'ann example@example.com', 'ann@exa mple.com', '@example.com', 'ann@',
            'ann@.com', 'ann@example..com', 'ann..lee@example.com', '.ann@example.com', 'ann.@example.com', 'ann@123.123.123.123', '"ann"@example.com',
            'ann(comment)@example.com', 'ann@exämple.com', 'ünï@example.com', 'ann@example.invalid', 'test@test.test', 'ann@-example.com', 'ann@example-.com',
        ]);
    }

    /** @dataProvider badEmails */
    public function test_a_broken_email_is_refused_on_every_form(string $email): void
    {
        foreach (['contact', 'modal', 'hero-quiz', 'package-quote', 'question'] as $form) {
            $this->postJson('/enquiry', $this->payload(['email' => $email, 'form_name' => $form]))->assertStatus(422)->assertJsonValidationErrors('email');
        }
        $this->assertSame(0, Enquiry::count());
    }

    public static function goodEmails(): array
    {
        return array_map(fn ($e) => [$e], ['ann@example.com', 'Ann.Lee+trip@Sub.Example.co.uk', 'a_b-c@my-site.travel', "o'neil@example.org", 'ann123@example.com']);
    }

    /** @dataProvider goodEmails */
    public function test_a_real_looking_email_still_goes_through(string $email): void
    {
        $this->postJson('/enquiry', $this->payload(['email' => $email]))->assertOk();
    }

    public static function badPhones(): array
    {
        return [
            'zeros' => ['US', '0000000000'], 'ones' => ['US', '1111111111'], 'ascending' => ['US', '1234567890'], 'area code starts with 1' => ['US', '1555123456'],
            'exchange starts with 1' => ['US', '2121551234'], 'exchange starts with 0' => ['US', '2120551234'], 'same digit' => ['US', '5555555555'],
            'symbols inside' => ['US', '212555!@#0123'], 'letters mixed in' => ['US', '212555abcd0123'], 'line break' => ['US', "212555\n0123"],
            'tab' => ['US', "212\t5550123"], 'too short' => ['US', '212555'], 'too long' => ['US', '21255501234'], 'canada zeros' => ['CA', '0000000000'],
            'uk same digit' => ['GB', '7777777777'], 'uk too short' => ['GB', '77009'],
        ];
    }

    /** @dataProvider badPhones */
    public function test_an_impossible_or_messy_phone_is_refused(string $iso, string $phone): void
    {
        $this->postJson('/enquiry', $this->payload(['country' => $iso, 'phone' => $phone]))->assertStatus(422)->assertJsonValidationErrors('phone');
        $this->assertSame(0, Enquiry::count());
    }

    public static function goodPhones(): array
    {
        return [
            'plain' => ['US', '2125551234'], 'international' => ['US', '+12125551234'], 'brackets' => ['US', '(212) 555-0123'], 'spaced' => ['US', '+1 212 555 0123'],
            'dots' => ['US', '212.555.0123'], 'canada' => ['CA', '4165550123'], 'uk' => ['GB', '07700 900123'], 'uk international' => ['GB', '+44 7700 900123'],
        ];
    }

    /** @dataProvider goodPhones */
    public function test_a_normal_phone_number_still_goes_through(string $iso, string $phone): void
    {
        $this->postJson('/enquiry', $this->payload(['country' => $iso, 'phone' => $phone]))->assertOk();
    }

    public function test_the_error_messages_are_unchanged(): void
    {
        $r = $this->postJson('/enquiry', $this->payload(['email' => 'ann@example', 'phone' => '0000000000']))->assertStatus(422);
        $this->assertSame('Please enter a valid email address.', $r->json('errors.email.0'));
        $this->assertSame('Please enter a valid 10-digit phone number.', $r->json('errors.phone.0'));
    }

    public function test_the_list_pages_in_the_sitemap_carry_the_date_of_their_newest_content_not_now(): void
    {
        foreach ([\App\Models\Page::class, \App\Models\TourType::class, \App\Models\Experience::class, \App\Models\TravelStyle::class, \App\Models\Faq::class, \App\Models\TeamMember::class, \App\Models\Testimonial::class] as $m) {
            $m::query()->update(['updated_at' => '2026-01-10 09:00:00']);
        }
        Package::query()->update(['updated_at' => '2026-03-01 10:00:00']);
        Post::query()->update(['updated_at' => '2026-02-01 10:00:00']);
        $newest = Package::published()->where('noindex', false)->first();
        $newest?->forceFill(['updated_at' => '2026-04-15 12:00:00'])->saveQuietly();

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString(now()->format('Y-m-d\TH'), $xml, 'no page may be dated "now"');
        $this->assertMatchesRegularExpression('#<loc>'.preg_quote(route('tours.index'), '#').'</loc>\s*<lastmod>2026-01-10T#', $xml);
        $this->assertMatchesRegularExpression('#<loc>'.preg_quote(route('faqs'), '#').'</loc>\s*<lastmod>2026-01-10T#', $xml);
        $this->assertMatchesRegularExpression('#<loc>'.preg_quote(route('journal.index'), '#').'</loc>\s*<lastmod>2026-02-01T#', $xml);
        $this->assertMatchesRegularExpression('#<loc>'.preg_quote(route('packages.index'), '#').'</loc>\s*<lastmod>2026-04-15T#', $xml);
        $this->assertMatchesRegularExpression('#<loc>'.preg_quote(route('home'), '#').'</loc>\s*<lastmod>2026-04-15T#', $xml);
        // the same request twice gives the same dates
        $this->assertSame($xml, $this->get('/sitemap.xml')->getContent());
    }
}
