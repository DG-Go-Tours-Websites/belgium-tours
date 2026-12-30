<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitleLengthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function title(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        preg_match('#<title>(.*?)</title>#s', $html, $m);

        return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5);
    }

    public function test_every_page_in_the_sitemap_has_a_title_of_60_characters_or_fewer(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m);
        $this->assertNotEmpty($m[1]);

        foreach ($m[1] as $loc) {
            $path = parse_url($loc, PHP_URL_PATH) ?: '/';
            $this->assertLessThanOrEqual(60, mb_strlen($this->title($path)), $path.' -> '.$this->title($path));
        }
    }

    public function test_journal_and_travel_style_titles_follow_the_short_patterns(): void
    {
        $post = \App\Models\Post::first();
        $this->assertSame($post->title.' | Go Belgium Trips', $this->title('/journal/'.$post->slug));

        $style = \App\Models\TravelStyle::active()->first();
        if (! $style->seo_title) {
            $this->assertSame($style->name.' in Belgium | Go Belgium Trips', $this->title('/travel-styles/'.$style->slug));
        }
    }

    public function test_the_migration_shortens_only_saved_titles_that_are_still_over_60(): void
    {
        $long = Package::first();
        $long->forceFill(['slug' => 'belgium-by-road-a-six-day-journey-through-historic-cities-castles-and-countryside',
            'seo_title' => 'Belgium by Road: A Six-Day Journey Through Historic Cities, Castles and Countryside'])->save();
        $custom = Package::where('id', '!=', $long->id)->first();
        $custom->forceFill(['slug' => 'wallonia-by-rail-brussels-dinant-namur-and-mons-hidden-treasures-of-wallonia', 'seo_title' => 'My own short title'])->save();
        $page = Page::where('slug', 'destinations')->first();
        $page->forceFill(['seo_title' => 'Belgium Destinations: Bruges, Ghent & More | Go Belgium Trips'])->save();

        $migration = require base_path('database/migrations/2026_12_30_000002_shorten_seo_titles_over_60_characters.php');
        $migration->up();
        $migration->up(); // safe to run twice

        $this->assertSame('Belgium by Road: A Six-Day Journey | Go Belgium Trips', $long->fresh()->seo_title);
        $this->assertSame('My own short title', $custom->fresh()->seo_title, 'a title already 60 or shorter is never touched');
        $this->assertSame('Destinations: Bruges, Ghent & More | Go Belgium Trips', $page->fresh()->seo_title);
        $this->assertSame('Belgium by Road: A Six-Day Journey | Go Belgium Trips', $this->title('/packages/'.$long->fresh()->slug));
    }
}
