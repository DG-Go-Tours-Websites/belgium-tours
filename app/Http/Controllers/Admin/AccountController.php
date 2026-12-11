<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\History;
use App\Services\Security\Passkeys;
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;

/** "My sign-in security": each admin's own authenticator app and passkeys. Every change asks for the password again. */
class AccountController extends Controller
{
    private const SETUP = 'security.totp_setup';

    public function show(Request $request)
    {
        $user = $request->user();
        $secret = $user->hasTwoFactor() ? null : $request->session()->get(self::SETUP);
        $qr = null;
        if ($secret) {
            $writer = new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd));
            $svg = $writer->writeString(Totp::uri($secret, $user->email, config('gotour.admin_name')));
            $qr = 'data:image/svg+xml;base64,'.base64_encode($svg);
        }

        return view('admin.account', [
            'user' => $user,
            'secret' => $secret,
            'qr' => $qr,
            'codes' => session('recovery_codes'),
            'passkeys' => $user->passkeys()->latest()->get(),
        ]);
    }

    public function startTwoFactor(Request $request)
    {
        $this->confirmPassword($request);
        abort_if($request->user()->hasTwoFactor(), 409);
        $request->session()->put(self::SETUP, Totp::secret());

        return redirect()->route('admin.account.show');
    }

    public function confirmTwoFactor(Request $request)
    {
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:20']])['code'];
        $secret = $request->session()->get(self::SETUP);
        $step = $secret ? Totp::verify($secret, $code) : null;
        if ($step === null) {
            return back()->withErrors(['code' => 'That code does not match. Check the time on your phone and enter the newest code.']);
        }

        $user = $request->user();
        $codes = app(History::class)->track('admin_user', $user, function () use ($user, $secret, $step) {
            $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_last_step' => $step]);
            // "Remember me" cookies made before two-factor was on must not skip it.
            $user->setRememberToken(\Illuminate\Support\Str::random(60));

            return $user->newRecoveryCodes();
        });
        $request->session()->forget(self::SETUP);

        return redirect()->route('admin.account.show')->with('status', 'Two-factor sign-in is on.')->with('recovery_codes', $codes);
    }

    public function recoveryCodes(Request $request)
    {
        $this->confirmPassword($request);
        abort_unless($request->user()->hasTwoFactor(), 409);

        $user = $request->user();

        return redirect()->route('admin.account.show')->with('status', 'New recovery codes made. The old ones no longer work.')
            ->with('recovery_codes', app(History::class)->track('admin_user', $user, fn () => $user->newRecoveryCodes()));
    }

    public function disableTwoFactor(Request $request)
    {
        $this->confirmPassword($request);
        $user = $request->user();
        app(History::class)->track('admin_user', $user, fn () => $user->clearTwoFactor());

        return redirect()->route('admin.account.show')->with('status', 'Two-factor sign-in is off.');
    }

    public function passkeyOptions(Request $request, Passkeys $passkeys)
    {
        $this->confirmPassword($request);

        return response()->json($passkeys->registrationOptions($request, $request->user()));
    }

    public function storePasskey(Request $request, Passkeys $passkeys)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'clientDataJSON' => ['required', 'string', 'max:5000'],
            'attestationObject' => ['required', 'string', 'max:20000'],
        ]);

        try {
            app(History::class)->track('admin_user', $request->user(), fn () => $passkeys->register($request, $request->user(), $data['name'], $data['clientDataJSON'], $data['attestationObject']));
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The passkey could not be saved. Try again.'], 422);
        }
        $request->session()->flash('status', 'Passkey added.');

        return response()->json(['redirect' => route('admin.account.show')]);
    }

    public function destroyPasskey(Request $request, int $passkey)
    {
        $this->confirmPassword($request);
        $user = $request->user();
        $key = $user->passkeys()->findOrFail($passkey);
        app(History::class)->track('admin_user', $user, fn () => $key->delete());

        return redirect()->route('admin.account.show')->with('status', 'Passkey removed.');
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['current_password' => ['required', 'current_password']], [
            'current_password.required' => 'Enter your password to confirm.',
            'current_password.current_password' => 'That password is not correct.',
        ]);
    }
}
