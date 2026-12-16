<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Support\Lines;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackagePageLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_typed_text_keeps_its_paragraphs_line_breaks_and_lists_and_stays_escaped(): void
    {
        $this->assertSame('<p>One<br>Two</p><p>Three &lt;b&gt;</p><ul><li>Four</li><li>Five</li></ul>', (string) Lines::html("One\r\nTwo\r\n\r\nThree <b>\r\n- Four\r\n• Five"));
    }

    public function test_highlight_lines_become_bullets_and_a_line_ending_in_a_colon_stays_a_heading(): void
    {
        $this->assertSame('<ul><li>Visit</li><li>Return</li></ul><p>Driving time:</p><ul><li>10 minutes</li></ul><p>One sentence.</p>', (string) Lines::html("Visit\nReturn\n\nDriving time:\n10 minutes\n\nOne sentence.", true));
    }

    public function test_saving_a_package_returns_to_its_edit_screen_whatever_the_referrer(): void
    {
        $this->seed(DatabaseSeeder::class);
        $package = Package::published()->first();
        $edit = route('admin.packages.edit', $package);
        $this->actingAs(\App\Models\AdminUser::first())->from('/nowhere');

        $this->put(route('admin.packages.update', $package), [])->assertRedirect($edit)->assertSessionHasErrors('title');
        $this->put(route('admin.packages.update', $package), ['title' => $package->title, 'nights' => 2, 'currency' => 'EUR'])->assertRedirect($edit);
    }

    public function test_the_summary_has_its_own_section_above_the_highlights(): void
    {
        $this->seed(DatabaseSeeder::class);
        $package = Package::published()->first();
        $package->update(['summary' => 'Zebra summary', 'highlights' => [['title' => 'A stop', 'text' => '']]]);

        $this->get(route('packages.show', $package->slug))->assertSeeInOrder(['</h1>', 'id="pd"', 'Zebra summary', 'id="hl"'], false);
    }

    public function test_highlights_show_as_a_bullet_list_only_when_chosen(): void
    {
        $this->seed(DatabaseSeeder::class);
        $package = Package::published()->first();
        $package->update(['highlights' => [['title' => 'Zebra stop', 'text' => "First line\nSecond line"]]]);
        $url = route('packages.show', $package->slug);

        $this->get($url)->assertDontSee('pkg-bullets')->assertSee('<ul><li>First line</li><li>Second line</li></ul>', false);

        $package->update(['highlight_style' => 'bullets']);
        $this->get($url)->assertSee('<ul class="pkg-bullets', false)->assertSee('Zebra stop')->assertDontSee('id="highlight-p-0"', false);
    }
}
