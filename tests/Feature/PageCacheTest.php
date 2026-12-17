<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Setting;
use App\Support\PageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Stored copies of the public pages: they spare the database when many visitors arrive at once. */
class PageCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['gotour.page_cache.enabled' => true]);
        Cache::flush();
    }

    private function state($response): ?string
    {
        return $response->headers->get('X-Page-Cache');
    }

    public function test_the_second_visit_comes_from_the_stored_copy_and_needs_no_database(): void
    {
        $this->assertSame('MISS', $this->state($this->get('/about')->assertOk()));

        DB::flushQueryLog();
        DB::enableQueryLog();
        $second = $this->get('/about')->assertOk();
        $queries = DB::getQueryLog();

        $this->assertSame('HIT', $this->state($second));
        $this->assertSame([], $queries, 'A stored page must not touch the database');
        $second->assertSee('Go Belgium Trips');
    }

    public function test_every_visitor_gets_their_own_form_token(): void
    {
        $first = $this->get('/contact')->assertOk();
        $tokenOne = session()->token();
        $this->assertStringContainsString($tokenOne, $first->getContent());

        $this->flushSession();
        $second = $this->get('/contact')->assertOk();
        $tokenTwo = session()->token();

        $this->assertSame('HIT', $this->state($second));
        $this->assertNotSame($tokenOne, $tokenTwo);
        $this->assertStringContainsString($tokenTwo, $second->getContent());
        $this->assertStringNotContainsString($tokenOne, $second->getContent());
        $this->assertStringNotContainsString(PageCache::TOKEN, $second->getContent());
    }

    public function test_tracking_cookies_are_still_set_on_a_stored_page(): void
    {
        $this->get('/about')->assertOk();
        $this->flushSession();
        $hit = $this->get('/about?utm_source=google&gclid=ABC123')->assertOk();

        $this->assertSame('HIT', $this->state($hit)); // ad parameters share the one stored copy
        $hit->assertCookie('gt_last');
        $this->assertStringNotContainsString('ABC123', $hit->getContent());
    }

    public function test_only_known_query_values_are_stored(): void
    {
        $this->get('/packages?type=self-drive')->assertOk();
        $this->assertSame('HIT', $this->state($this->get('/packages?type=self-drive&utm_campaign=x')));
        $this->assertSame('MISS', $this->state($this->get('/packages?type=coach-tours')));
        $this->assertSame('BYPASS', $this->state($this->get('/packages?junk=1')));
        $this->assertSame('BYPASS', $this->state($this->get('/packages?type='.str_repeat('a', 80))));
    }

    public function test_forms_errors_the_thank_you_page_and_missing_pages_are_never_stored(): void
    {
        $this->assertNull($this->state($this->get('/thank-you')));
        $this->assertNull($this->state($this->get('/packages/no-such-package')->assertNotFound()));
        $this->assertNull($this->state($this->get('/packages/no-such-package')));

        // A visitor who just got form errors must see them, and the page with errors is never stored.
        $this->post('/enquiry', ['form_name' => 'contact'])->assertSessionHasErrors();
        $this->assertSame('BYPASS', $this->state($this->get('/contact')->assertOk()));
    }

    public function test_a_signed_in_admin_always_sees_the_live_page(): void
    {
        $this->get('/about')->assertOk();
        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());

        $this->assertSame('BYPASS', $this->state($this->get('/about')->assertOk()));
    }

    public function test_saving_in_the_admin_refreshes_the_stored_pages(): void
    {
        $this->assertStringNotContainsString('555 0199', $this->get('/')->getContent());
        $this->assertSame('HIT', $this->state($this->get('/')));

        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());
        $this->put('/admin/settings', ['brand_name' => 'Go Belgium Trips', 'legal_company_name' => 'Go Belgium Trips', 'phone' => '+32 2 555 0199'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->flushSession();

        $fresh = $this->get('/');
        $this->assertSame('MISS', $this->state($fresh));
        $this->assertStringContainsString('555 0199', $fresh->getContent());
    }

    public function test_a_failed_admin_save_or_a_sign_in_does_not_refresh_the_pages(): void
    {
        $this->get('/about')->assertOk();
        $version = PageCache::version();

        $this->actingAs(AdminUser::where('email', 'admin@test.example')->firstOrFail());
        $this->put('/admin/settings', ['brand_name' => 'X', 'legal_company_name' => 'X Ltd', 'gtm_id' => 'bad'])->assertSessionHasErrors('gtm_id');

        $this->assertSame($version, PageCache::version());
    }

    public function test_an_old_copy_is_rebuilt_after_the_time_is_up_and_served_while_someone_else_rebuilds_it(): void
    {
        $this->get('/faqs')->assertOk();
        $this->travel(11)->minutes();

        // Someone else is already rebuilding it: this visitor gets the older copy at once.
        $lock = Cache::lock(PageCache::keyFor(\Illuminate\Http\Request::create(config('app.url').'/faqs', 'GET')).':lock', 30);
        $this->assertTrue($lock->get());
        $this->assertSame('STALE', $this->state($this->get('/faqs')->assertOk()));
        $lock->release();

        $this->assertSame('MISS', $this->state($this->get('/faqs')->assertOk()));
        $this->assertSame('HIT', $this->state($this->get('/faqs')));
    }

    public function test_it_can_be_switched_off(): void
    {
        config(['gotour.page_cache.enabled' => false]);
        $this->assertNull($this->state($this->get('/about')->assertOk()));
        $this->assertNull($this->state($this->get('/about')));
    }

    public function test_the_sitemap_is_stored_with_its_content_type(): void
    {
        $this->get('/sitemap.xml')->assertOk();
        $hit = $this->get('/sitemap.xml')->assertOk();

        $this->assertSame('HIT', $this->state($hit));
        $this->assertStringContainsString('application/xml', (string) $hit->headers->get('Content-Type'));
    }
}
