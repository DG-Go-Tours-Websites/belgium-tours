<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\HistoryEntry;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Admin > Packages: highlights and itinerary days with their own photos. */
class PackageItemPhotosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('new.jpg', 1800, 1200);
    }

    private function save(Package $p, array $lists)
    {
        return $this->put(route('admin.packages.update', $p), [
            'title' => $p->title, 'slug' => $p->slug, 'nights' => $p->nights, 'currency' => 'EUR',
            'tour_type_id' => $p->tour_type_id, 'is_published' => 1,
        ] + $lists);
    }

    public function test_photos_are_uploaded_shown_reordered_removed_and_restored(): void
    {
        $p = Package::published()->firstOrFail();
        $this->get(route('admin.packages.edit', $p))->assertOk()->assertSee('Tour highlights')->assertSee('Day-by-day itinerary');

        $this->save($p, [
            'highlights_present' => 1, 'highlights' => [
                ['title' => 'Zebra first', 'text' => 'Zebra first text', 'file' => $this->photo(), 'image_alt' => 'Zebra highlight photo'],
                ['title' => 'Zebra second'],
            ],
            'itinerary_present' => 1, 'itinerary' => [
                ['title' => 'Zebra day', 'text' => 'Zebra day text', 'points' => "Zebra point\nZebra other", 'file' => $this->photo(), 'image_alt' => 'Zebra day photo'],
            ],
        ])->assertSessionHasNoErrors();

        $p->refresh();
        $hl = $p->highlights[0]['image'];
        $day = $p->itinerary[0]['image'];
        $this->assertSame(['Zebra point', 'Zebra other'], $p->itinerary[0]['points']);
        $this->get("/$hl-800.webp")->assertOk();
        $this->get(route('packages.show', $p->slug))->assertOk()
            ->assertSee($hl.'-800.webp', false)->assertSee($day.'-800.webp', false)
            ->assertSee('alt="Zebra highlight photo"', false)->assertSee('alt="Zebra day photo"', false)
            ->assertSeeInOrder(['Zebra first', 'Zebra first text', 'Zebra second', 'Zebra day', 'Zebra point']);

        // Reorder the highlights (the photo moves with its row) and remove the day's photo
        $this->save($p, [
            'highlights_present' => 1, 'highlights' => [['title' => 'Zebra second'], ['title' => 'Zebra first', 'image' => $hl, 'image_alt' => 'Zebra highlight photo']],
            'itinerary_present' => 1, 'itinerary' => [['title' => 'Zebra day', 'text' => 'Zebra day text', 'image' => '']],
        ])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame($hl, $p->highlights[1]['image']);
        $this->assertArrayNotHasKey('image', $p->itinerary[0]);

        $entry = HistoryEntry::orderByDesc('id')->firstOrFail();
        $this->post(route('admin.history.restore', $entry), ['fields' => ['itinerary'], 'confirm' => 1, 'version' => 'before'])->assertSessionHasNoErrors();
        $this->assertSame($day, $p->refresh()->itinerary[0]['image']);

        // A save from a form without the lists keeps them
        $this->save($p, [])->assertSessionHasNoErrors();
        $this->assertCount(2, $p->refresh()->highlights);
    }

    public function test_a_photo_needs_a_description_and_a_foreign_path_is_refused(): void
    {
        $p = Package::firstOrFail();

        $this->save($p, ['highlights' => [['title' => 'A', 'file' => $this->photo()]]])->assertSessionHasErrors('highlights.0.image_alt');
        $this->save($p, ['itinerary' => [['title' => 'A', 'file' => $this->photo()]]])->assertSessionHasErrors('itinerary.0.image_alt');
        $this->save($p, ['highlights' => [['title' => '', 'file' => $this->photo(), 'image_alt' => 'x']]])->assertSessionHasErrors('highlights.0.title');
        $this->save($p, ['itinerary' => [['title' => 'A', 'image' => 'storage/uploads/someone-else', 'image_alt' => 'x']]])->assertSessionHasErrors('itinerary.0.image');
    }

    public function test_old_one_line_highlights_still_work(): void
    {
        $this->assertSame(
            ['title' => 'Bruges', 'text' => 'two nights', 'image' => '', 'image_alt' => ''],
            Package::highlightRows(['Bruges: two nights'])[0],
        );
    }
}
