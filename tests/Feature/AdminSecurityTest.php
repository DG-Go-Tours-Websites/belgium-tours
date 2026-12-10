<?php

namespace Tests\Feature;

use App\Mail\SecurityAlert;
use App\Models\AdminUser;
use App\Models\IpBlock;
use App\Models\LoginFailure;
use App\Models\Setting;
use App\Services\Security\Passkeys;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'secret-pass-123';

    private const IP = '93.184.216.34';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Mail::fake();
        Http::preventStrayRequests();
    }

    private function admin(): AdminUser
    {
        return AdminUser::where('email', 'admin@test.example')->firstOrFail();
    }

    private function attempt(string $password, string $url = '/admin/login', string $ip = self::IP)
    {
        // A fresh minute each time, so that the per-minute throttle does not get in the way of the block under test.
        $this->travel(61)->seconds();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post($url, ['email' => 'admin@test.example', 'password' => $password]);
    }

    private function save(array $over = [])
    {
        return $this->actingAs($this->admin())->put('/admin/security', $over + [
            'current_password' => self::PASSWORD, 'max_attempts' => 5, 'window_minutes' => 15, 'block_minutes' => 60, 'abuse_threshold' => 75,
        ]);
    }

    public function test_repeated_failures_block_the_address_and_email_it(): void
    {
        Setting::put('sec_alert_email', 'owner@example.com');

        for ($i = 0; $i < 5; $i++) {
            $this->attempt('wrong'.$i)->assertSessionHasErrors('email');
        }

        $this->assertDatabaseHas('ip_blocks', ['ip' => self::IP, 'attempts' => 5]);
        Mail::assertSent(SecurityAlert::class, fn (SecurityAlert $m) => $m->ip === self::IP && $m->hasTo('owner@example.com'));
        Mail::assertSent(SecurityAlert::class, 1);

        // Even the right password is refused now, and so is the form itself.
        $this->attempt(self::PASSWORD)->assertStatus(429);
        $this->assertGuest();
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->get('/admin/login')->assertStatus(429);
        // The public website is not affected, and another address can still sign in.
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->get('/contact')->assertOk();
        $this->attempt(self::PASSWORD, ip: '93.184.216.99')->assertRedirect(route('admin.dashboard'));
    }

    public function test_the_block_ends_and_trusted_addresses_are_never_blocked(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->attempt('wrong');
        }
        $this->travel(61)->minutes();
        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
        auth()->logout();

        Setting::put('sec_trusted_ips', "93.184.216.0/24\n10.0.0.1");
        IpBlock::query()->delete();
        for ($i = 0; $i < 7; $i++) {
            $this->attempt('wrong');
        }
        $this->assertSame(0, IpBlock::count());
    }

    public function test_the_shared_network_blocks_dangerous_addresses_and_gets_reports(): void
    {
        Setting::put('sec_abuse_key', Crypt::encryptString('abuse-key'));
        Setting::put('sec_abuse_check', '1');
        Setting::put('sec_abuse_report', '1');
        Http::fake([
            'api.abuseipdb.com/api/v2/check*' => Http::sequence()
                ->push(['data' => ['abuseConfidenceScore' => 100]])
                ->push(['data' => ['abuseConfidenceScore' => 0]]),
            'api.abuseipdb.com/api/v2/report' => Http::response(['data' => []]),
        ]);

        $this->attempt(self::PASSWORD, ip: '93.184.216.7')->assertStatus(429);
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->attempt('wrong');
        }
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/report') && $r['ip'] === self::IP && ! str_contains($r['comment'], 'admin@'));
    }

    public function test_a_network_outage_never_locks_the_owner_out(): void
    {
        Setting::put('sec_abuse_key', Crypt::encryptString('abuse-key'));
        Setting::put('sec_abuse_check', '1');
        Http::fake(['*' => Http::response('down', 500)]);

        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
    }

    public function test_totp_matches_the_published_test_values(): void
    {
        $secret = Totp::base32('12345678901234567890'); // RFC 6238, appendix B
        $this->assertSame('287082', Totp::code($secret, 59));
        $this->assertSame('081804', Totp::code($secret, 1111111109));
        $this->assertSame('005924', Totp::code($secret, 1234567890));
        $this->assertNull(Totp::verify($secret, '287082', 1, 59), 'a used code must not work again');
    }

    public function test_two_factor_set_up_and_sign_in(): void
    {
        $this->actingAs($this->admin())->post('/admin/account/two-factor', ['current_password' => 'nope'])->assertSessionHasErrors('current_password');
        $this->post('/admin/account/two-factor', ['current_password' => self::PASSWORD])->assertRedirect(route('admin.account.show'));
        $secret = session('security.totp_setup');
        $this->get('/admin/account')->assertOk()->assertSee('data:image/svg+xml;base64,', false);
        $this->put('/admin/account/two-factor', ['code' => '000000x'])->assertSessionHasErrors('code');
        $this->put('/admin/account/two-factor', ['code' => Totp::code($secret, now()->timestamp)])->assertSessionHas('recovery_codes');
        $recovery = session('recovery_codes')[0];
        $this->assertTrue($this->admin()->hasTwoFactor());
        $this->assertStringNotContainsString($secret, (string) \DB::table('admin_users')->value('two_factor_secret'));
        auth()->logout();

        // The password alone no longer signs in.
        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.two-factor'));
        $this->assertGuest();
        $this->get('/admin/two-factor')->assertOk();
        $this->post('/admin/two-factor', ['code' => '123'])->assertSessionHasErrors('code');
        $this->assertSame('two-factor', LoginFailure::latest('id')->first()->stage);
        $this->post('/admin/two-factor', ['code' => $recovery])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertCount(7, $this->admin()->two_factor_recovery_codes);
    }

    public function test_the_code_step_is_unreachable_without_the_password(): void
    {
        $this->get('/admin/two-factor')->assertRedirect(route('admin.login'));
        $this->post('/admin/two-factor', ['code' => '123456'])->assertRedirect(route('admin.login'));
        Setting::put('sec_login_path', 'staff-door');
        $this->get('/admin/two-factor')->assertNotFound();
    }

    public function test_custom_login_url_hides_the_standard_one(): void
    {
        $this->get('/staff-door')->assertNotFound();
        $this->save(['login_path' => 'staff-door'])->assertSessionHasNoErrors();
        $this->post('/admin/logout')->assertRedirect(url('staff-door'));

        $this->get('/admin/login')->assertNotFound();
        $this->post('/admin/login', ['email' => 'admin@test.example', 'password' => self::PASSWORD])->assertNotFound();
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/settings')->assertNotFound();
        $this->get('/some-other-word')->assertNotFound();
        $this->get('/staff-door')->assertOk()->assertSee('action="'.url('staff-door').'"', false);
        $this->attempt(self::PASSWORD, '/staff-door')->assertRedirect(route('admin.dashboard'));
    }

    public function test_custom_login_url_cannot_take_a_page_of_the_site(): void
    {
        foreach (['contact', 'packages', 'admin', 'images', 'Bad Word', 'abc'] as $path) {
            $this->save(['login_path' => $path])->assertSessionHasErrors('login_path');
        }
    }

    public function test_security_settings_need_the_password_and_the_key_is_encrypted(): void
    {
        $this->save(['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->save(['require_2fa' => '1'])->assertSessionHasErrors('require_2fa');
        $this->save(['abuse_key' => 'plain-abuse-key-1234'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('plain-abuse-key', (string) Setting::get('sec_abuse_key'));
        $this->get('/admin/security')->assertOk()->assertSee('1234')->assertDontSee('plain-abuse-key');
    }

    public function test_required_two_factor_sends_an_admin_to_set_it_up(): void
    {
        Setting::put('sec_require_2fa', '1');
        $this->actingAs($this->admin());
        $this->get('/admin/packages')->assertRedirect(route('admin.account.show'));
        $this->get('/admin/account')->assertOk();
    }

    public function test_weak_passwords_are_refused(): void
    {
        $this->actingAs($this->admin());
        $make = fn (string $password) => $this->post('/admin/users', ['name' => 'Marie Peeters', 'email' => 'marie@example.com', 'password' => $password, 'password_confirmation' => $password]);

        foreach (['Short1!a', 'alllowercase-123', 'NoNumbersHere-!', 'NoSymbols12345', 'Peeters-Canal-42'] as $weak) {
            $make($weak)->assertSessionHasErrors('password');
        }
        $make('Quiet-Canal-Waffle-42')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('admin_users', ['email' => 'marie@example.com']);
    }

    public function test_passkey_options_and_a_forged_passkey_is_refused(): void
    {
        $this->actingAs($this->admin())->postJson('http://localhost/admin/account/passkeys/options', ['current_password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('publicKey.rp.id', 'localhost')->assertJsonPath('publicKey.authenticatorSelection.userVerification', 'required');
        auth()->logout();

        $this->postJson('/admin/login/passkey/options')->assertOk()->assertJsonStructure(['publicKey' => ['challenge', 'rpId']]);
        $fake = Passkeys::encode('nonsense');
        $this->postJson('/admin/login/passkey', ['id' => $fake, 'clientDataJSON' => $fake, 'authenticatorData' => $fake, 'signature' => $fake])->assertStatus(422);
        $this->assertGuest();
        $this->assertSame('passkey', LoginFailure::latest('id')->first()->stage);
    }

    public function test_the_recovery_command_restores_access(): void
    {
        Setting::put('sec_login_path', 'staff-door');
        IpBlock::create(['ip' => self::IP, 'reason' => 'test', 'attempts' => 5, 'blocked_until' => now()->addHour()]);

        $this->artisan('admin:security reset-login')->assertSuccessful();
        $this->artisan('admin:security unblock all')->assertSuccessful();

        $this->attempt(self::PASSWORD)->assertRedirect(route('admin.dashboard'));
    }
}
