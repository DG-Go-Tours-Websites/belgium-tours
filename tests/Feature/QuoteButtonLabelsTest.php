<?php

namespace Tests\Feature;

use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteButtonLabelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_quote_buttons_and_form_submits_use_only_the_two_labels(): void
    {
        $this->seed();
        $urls = ['/', '/homepage-test', '/about', '/contact', '/faqs', '/testimonials', '/meet-our-team', '/packages',
            '/packages/'.Package::published()->first()->slug, '/tours', '/tours/self-drive', '/destinations', '/travel-styles', '/journal'];
        $old = '/(Inquire Now|Get Quote|Get a free quote|Get Your Free Quote|Get a Free Quote|Get [Qq]uote|Get Quote Now|Plan [Mm]y (Journey|journey|trip|Belgium)|Plan your trip|Start Your (Journey|Adventure)|Start planning|Send my request|Send message)\s*(<span|<svg|<\/button>)/';

        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression($old, $html, $url);
            $this->assertStringContainsString('Get a Quote', $html, $url);
            $this->assertStringContainsString('Get My Free Quote', $html, $url);
        }
    }
}
