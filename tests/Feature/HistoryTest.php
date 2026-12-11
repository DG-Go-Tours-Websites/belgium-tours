<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Experience;
use App\Models\Faq;
use App\Models\HistoryEntry;
use App\Models\Media;
use App\Models\Package;
use App\Models\Page;
use App\Models\QuizStep;
use App\Models\Setting;
use App\Models\TourType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs($this->admin());
    }

    private function admin(): AdminUser
    {
        return AdminUser::where('email', 'admin@test.example')->firstOrFail();
    }

    private function editor(): AdminUser
    {
        return AdminUser::create(['name' => 'Ed Itor', 'email' => 'ed@test.example', 'password' => 'secret-pass-123', 'role' => 'editor']);
    }

    private function entry(): HistoryEntry
    {
        return HistoryEntry::orderByDesc('id')->firstOrFail();
    }

    /** The package form as the browser would send it. */
    private function packageForm(Package $p, array $over = []): array
    {
        return array_merge([
            'title' => $p->title, 'slug' => $p->slug, 'tour_type_id' => $p->tour_type_id, 'destination_id' => $p->destination_id,
            'nights' => $p->nights, 'price_from' => $p->price_from, 'original_price' => $p->original_price, 'currency' => $p->currency,
            'route' => $p->route, 'summary' => $p->summary, 'description' => $p->description,
            'highlights' => implode("\n", (array) $p->highlights), 'inclusions' => implode("\n", (array) $p->inclusions), 'exclusions' => implode("\n", (array) $p->exclusions),
            'itinerary' => $p->itinerary, 'faqs' => $p->faqs, 'sort' => $p->sort,
            'is_published' => $p->is_published, 'is_featured' => $p->is_featured, 'noindex' => $p->noindex,
            'experience_ids' => $p->experiences()->pluck('experiences.id')->all(),
            'travel_style_ids' => $p->travelStyles()->pluck('travel_styles.id')->all(),
            'existing' => $p->images->mapWithKeys(fn ($i) => [$i->id => ['alt' => $i->alt, 'sort' => $i->sort]])->all(),
        ], $over);
    }

    private function restore(HistoryEntry $entry, array $fields, array $over = [])
    {
        return $this->post(route('admin.history.restore', $entry), array_merge(['fields' => $fields, 'confirm' => 1, 'version' => 'before'], $over));
    }

    public function test_create_update_and_delete_are_recorded_with_snapshots_and_unchanged_saves_are_skipped(): void
    {
        $this->post('/admin/faqs', ['question' => 'Is it flat?', 'answer' => 'Mostly.', 'sort' => 1, 'active' => 1])->assertRedirect();
        $faq = Faq::where('question', 'Is it flat?')->firstOrFail();
        $this->assertSame(['created', null, 'Mostly.'], [$this->entry()->action, $this->entry()->before, $this->entry()->after['answer']]);

        $count = HistoryEntry::count();
        $this->put("/admin/faqs/{$faq->id}", ['question' => 'Is it flat?', 'answer' => 'Mostly.', 'sort' => 1, 'active' => 1])->assertRedirect();
        $this->assertSame($count, HistoryEntry::count(), 'nothing changed, nothing recorded');

        $this->put("/admin/faqs/{$faq->id}", ['question' => 'Is it flat?', 'answer' => 'Hilly in the Ardennes.', 'sort' => 1, 'active' => 1]);
        $this->assertSame(['answer'], $this->entry()->changed);
        $this->assertSame('Mostly.', $this->entry()->before['answer']);

        $this->delete("/admin/faqs/{$faq->id}");
        $this->assertSame(['deleted', null], [$this->entry()->action, $this->entry()->after]);
        $this->assertSoftDeleted($faq);
    }

    public function test_package_snapshot_has_gallery_itinerary_and_faqs_and_selected_fields_can_be_restored_and_undone(): void
    {
        $p = Package::with('images')->firstOrFail();
        $p->images()->create(['path' => $p->hero_image, 'alt' => 'Gallery one', 'sort' => 1]);
        $p->update(['itinerary' => [['title' => 'Arrive', 'text' => 'Settle in', 'points' => ['Walk']]], 'faqs' => [['question' => 'Q?', 'answer' => 'A.']]]);
        $p = $p->fresh('images');
        $old = ['title' => $p->title, 'summary' => $p->summary];

        $this->put("/admin/packages/{$p->id}", $this->packageForm($p, [
            'title' => 'New title', 'summary' => 'New summary', 'itinerary' => [['title' => 'Other', 'text' => 'Day']], 'existing' => [$p->images[0]->id => ['alt' => 'Renamed', 'sort' => 1]],
        ]))->assertSessionHasNoErrors();

        $entry = $this->entry();
        $this->assertSame('Gallery one', $entry->before['gallery'][0]['alt']);
        $this->assertSame('Arrive', $entry->before['itinerary'][0]['title']);
        $this->assertSame('Q?', $entry->before['faqs'][0]['question']);

        $this->get(route('admin.history.show', $entry))->assertOk()->assertSee('Restore selected fields')->assertSee($old['title'])->assertSee('New title');

        // only the title, the itinerary and the gallery
        $this->restore($entry, ['title', 'itinerary', 'gallery'])->assertSessionHasNoErrors()->assertRedirect(route('admin.history.index'));
        $p = $p->fresh('images');
        $this->assertSame($old['title'], $p->title);
        $this->assertSame('New summary', $p->summary, 'not selected, so kept');
        $this->assertSame(['Walk'], $p->itinerary[0]['points']);
        $this->assertSame('Gallery one', $p->images[0]->alt);

        $restored = $this->entry();
        $this->assertSame(['restored', $entry->id], [$restored->action, $restored->restored_from_id]);

        // and the restore can be undone
        $this->restore($restored, ['title'])->assertSessionHasNoErrors();
        $this->assertSame('New title', $p->fresh()->title);
    }

    public function test_restore_uses_the_normal_validation_and_sanitiser(): void
    {
        $page = Page::where('slug', 'about')->firstOrFail();
        $page->update(['body' => '<p>Safe</p><script>alert(1)</script><p onclick="x()">Hi</p>']); // as if stored before the sanitiser
        $this->put("/admin/pages/{$page->id}", ['title' => $page->title, 'body' => '<p>Changed</p>'])->assertSessionHasNoErrors();

        $this->restore($this->entry(), ['body'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('<script', $page->fresh()->body);
        $this->assertStringNotContainsString('onclick', $page->fresh()->body);

        // a value the form would refuse is refused on restore too
        $faq = Faq::firstOrFail();
        $faq->update(['question' => str_repeat('x', 300)]);
        $this->put("/admin/faqs/{$faq->id}", ['question' => 'Short', 'answer' => 'A', 'active' => 1])->assertSessionHasNoErrors();
        $this->restore($this->entry(), ['question'])->assertSessionHasErrors('question');
        $this->assertSame('Short', $faq->fresh()->question);
    }

    public function test_secrets_are_never_stored(): void
    {
        $this->put('/admin/ghl', ['location_id' => 'loc123', 'api_token' => 'pit-super-secret-token', 'send' => 1])->assertSessionHasNoErrors();
        $this->put('/admin/recaptcha', ['site_key' => 'site-1', 'secret_key' => 'recaptcha-secret-value', 'enabled' => 1]);
        $this->post('/admin/users', ['name' => 'New Person', 'email' => 'np@test.example', 'password' => 'Zebra!Quartz-91-lamp', 'password_confirmation' => 'Zebra!Quartz-91-lamp'])->assertSessionHasNoErrors();

        $dump = json_encode(HistoryEntry::all()->toArray());
        foreach (['pit-super-secret-token', 'recaptcha-secret-value', 'Zebra!Quartz', '$2y$', Setting::get('ghl_api_token')] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
        $this->get('/admin/history?area=Settings')->assertOk()->assertSee('changed (value hidden)');
    }

    public function test_a_settings_restore_puts_values_back_but_not_secrets(): void
    {
        $this->put('/admin/ghl', ['location_id' => 'first', 'api_token' => 'token-one', 'send' => 1]);
        $this->put('/admin/ghl', ['location_id' => 'second', 'api_token' => 'token-two', 'send' => 1]);
        $token = Setting::get('ghl_api_token');

        $this->restore($this->entry(), ['ghl_location_id', 'ghl_api_token'])->assertSessionHasNoErrors();
        $this->assertSame('first', Setting::get('ghl_location_id'));
        $this->assertSame($token, Setting::get('ghl_api_token'));
    }

    public function test_history_cannot_be_edited_or_deleted_and_editors_get_403_on_restore(): void
    {
        $faq = Faq::firstOrFail();
        $this->put("/admin/faqs/{$faq->id}", ['question' => 'Changed', 'answer' => 'A', 'active' => 1]);
        $entry = $this->entry();
        $this->delete("/admin/faqs/{$faq->id}");

        foreach ([fn () => $entry->update(['admin_name' => 'x']), fn () => $entry->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('history must be immutable');
            } catch (\LogicException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->actingAs($this->editor());
        $this->get('/admin/history')->assertOk()->assertDontSee('Restore this version');
        $this->get('/admin/trash')->assertOk();
        $this->get(route('admin.history.show', $entry))->assertForbidden();
        $this->restore($entry, ['question'])->assertForbidden();
        $this->post(route('admin.trash.restore', ['faq', $faq->id]))->assertForbidden();
        $this->delete(route('admin.trash.destroy', ['faq', $faq->id]), ['current_password' => 'secret-pass-123'])->assertForbidden();
        foreach (['/admin/users', '/admin/settings', '/admin/security', '/admin/snippets', '/admin/ghl', '/admin/sheets', '/admin/recaptcha'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_trash_restores_and_asks_for_a_new_url_name_when_it_is_taken(): void
    {
        $this->post('/admin/experiences', ['name' => 'Namur', 'active' => 1])->assertSessionHasNoErrors();
        $first = Experience::where('slug', 'namur')->firstOrFail();
        $package = Package::firstOrFail();
        $first->packages()->attach($package);
        $this->delete("/admin/experiences/{$first->id}");

        // the name is free again while the old one is in Trash
        $this->post('/admin/experiences', ['name' => 'Namur', 'active' => 1])->assertSessionHasNoErrors();
        // saving a package while a linked destination is in Trash keeps the link
        $this->put("/admin/packages/{$package->id}", $this->packageForm($package->load('images'), ['title' => 'Edited']))->assertSessionHasNoErrors();

        $this->get('/admin/trash')->assertOk()->assertSee('New URL name');
        $this->post(route('admin.trash.restore', ['destination', $first->id]))->assertSessionHasErrors('slug');
        $this->assertSoftDeleted($first);

        $this->post(route('admin.trash.restore', ['destination', $first->id]), ['slug' => 'namur-old'])->assertSessionHasNoErrors();
        $this->assertSame('namur-old', $first->fresh()->slug);
        $this->assertTrue($first->fresh()->packages->contains($package));
        $this->assertSame('restored', $this->entry()->action);
    }

    public function test_restoring_a_version_with_a_taken_url_name_asks_for_another(): void
    {
        $type = TourType::firstOrFail();
        $slug = $type->slug;
        $form = ['name' => $type->name, 'active' => 1, 'sort' => $type->sort];
        $this->put("/admin/tour-types/{$type->id}", $form + ['slug' => 'renamed'])->assertSessionHasNoErrors();
        $entry = $this->entry();
        TourType::create(['name' => 'Squatter', 'slug' => $slug]);

        $this->get(route('admin.history.show', $entry))->assertSee('New URL name');
        $this->restore($entry, ['slug'])->assertSessionHasErrors('slug');
        $this->restore($entry, ['slug'], ['slug' => 'brand-new'])->assertSessionHasNoErrors();
        $this->assertSame('brand-new', $type->fresh()->slug);
    }

    public function test_permanent_delete_needs_the_password_and_purged_items_are_explained(): void
    {
        $faq = Faq::firstOrFail();
        $this->delete("/admin/faqs/{$faq->id}");
        $entry = $this->entry();

        $this->delete(route('admin.trash.destroy', ['faq', $faq->id]))->assertSessionHasErrors('current_password');
        $this->delete(route('admin.trash.destroy', ['faq', $faq->id]), ['current_password' => 'nope'])->assertSessionHasErrors('current_password');
        $this->delete(route('admin.trash.destroy', ['faq', $faq->id]), ['current_password' => 'secret-pass-123'])->assertSessionHasNoErrors();

        $this->assertNull(Faq::withTrashed()->find($faq->id));
        $this->assertSame('purged', $this->entry()->action);
        $this->get(route('admin.history.show', $entry))->assertOk()->assertSee('deleted permanently');
        $this->restore($entry, ['question'])->assertStatus(410);
    }

    public function test_the_scheduled_purge_removes_only_what_is_older_than_sixty_days(): void
    {
        [$old, $new] = Faq::take(2)->get()->all();
        $old->delete();
        $new->delete();
        Faq::withTrashed()->whereKey($old->id)->update(['deleted_at' => now()->subDays(61)]);

        $this->artisan('history:purge-trash')->assertSuccessful();

        $this->assertNull(Faq::withTrashed()->find($old->id));
        $this->assertNotNull(Faq::withTrashed()->find($new->id));
    }

    public function test_missing_images_and_deleted_links_warn_instead_of_crashing(): void
    {
        $p = Package::with('images')->firstOrFail();
        $style = \App\Models\TravelStyle::firstOrFail();
        $p->travelStyles()->sync([$style->id]);
        $p->images()->create(['path' => 'storage/uploads/gone', 'alt' => 'Gone', 'sort' => 1]);
        $p->update(['hero_image' => 'storage/uploads/gone']);
        Storage::fake('public');

        $this->put("/admin/packages/{$p->id}", $this->packageForm($p->fresh('images'), ['title' => 'Changed', 'travel_style_ids' => [], 'hero_image' => UploadedFile::fake()->image('new.jpg', 900, 600), 'hero_image_alt' => 'New photo']))->assertSessionHasNoErrors();
        $newHero = $p->fresh()->hero_image;
        $entry = $this->entry();
        $style->delete();

        $this->get(route('admin.history.show', $entry))->assertOk()->assertSee('are in Trash')->assertSee('no longer exists. The current one will be kept');
        $this->restore($entry, ['title', 'travel_style_ids', 'gallery', 'hero_image'])->assertSessionHasNoErrors();
        $this->assertNotSame('Changed', $p->fresh()->title);
        $this->assertSame($newHero, $p->fresh()->hero_image, 'the missing photo is not put back');
    }

    public function test_quiz_answers_are_part_of_the_step(): void
    {
        $step = QuizStep::has('options')->firstOrFail();
        $option = $step->options()->firstOrFail();
        $count = $step->options()->count();
        $this->delete("/admin/quiz/options/{$option->id}");
        $this->assertSame($count, count($this->entry()->before['options']));

        $this->restore($this->entry(), ['options'])->assertSessionHasNoErrors();
        $this->assertSame($count, $step->options()->count());

        $this->delete("/admin/quiz/steps/{$step->id}");
        $this->post(route('admin.trash.restore', ['quiz_step', $step->id]))->assertSessionHasNoErrors();
        $this->assertSame($count, $step->fresh()->options()->count());
    }

    public function test_media_goes_to_trash_and_files_stay_while_in_use(): void
    {
        Storage::fake('public');
        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('a.jpg', 900, 600)], 'alt' => 'A canal'])->assertSessionHasNoErrors();
        $media = Media::latest('id')->firstOrFail();
        $file = substr($media->path, 8).'-800.webp';
        Package::firstOrFail()->update(['hero_image' => $media->path]);

        $this->delete("/admin/media/{$media->id}");
        $this->assertSoftDeleted($media);
        Storage::disk('public')->assertExists($file);

        $this->delete(route('admin.trash.destroy', ['media', $media->id]), ['current_password' => 'secret-pass-123'])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($file);
    }

    public function test_logins_are_listed_and_filters_work(): void
    {
        auth()->logout();
        $this->post('/admin/login', ['email' => 'admin@test.example', 'password' => 'secret-pass-123'])->assertRedirect();
        $this->assertSame('login', $this->entry()->action);
        $this->get('/admin/history?action=login&who='.$this->admin()->id.'&from='.now()->toDateString())->assertOk()->assertSee('1 entry')->assertSee('IP 127.0.0.1');
        $this->get('/admin/history?q=nothing-like-this')->assertSee('0 entries');
    }
}
