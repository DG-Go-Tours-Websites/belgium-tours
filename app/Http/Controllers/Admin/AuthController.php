<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Security\LoginGuard;
use App\Services\Security\Passkeys;
use App\Support\SecuritySettings;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    private const PENDING = 'security.pending';

    public function __construct(private LoginGuard $guard) {}

    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);

        if (! Auth::validate($credentials)) {
            $this->guard->failed((string) $request->ip(), $credentials['email'], 'password');

            return back()->withErrors(['email' => 'Those details do not match our records.'])->onlyInput('email');
        }

        $user = AdminUser::where('email', $credentials['email'])->firstOrFail();

        if ($user->hasTwoFactor()) {
            // The password was right, but nobody is signed in until the code is too.
            $request->session()->put(self::PENDING, ['id' => $user->id, 'remember' => $request->boolean('remember'), 'at' => time()]);

            return redirect()->route('admin.two-factor');
        }

        return redirect()->intended($this->signIn($request, $user, $request->boolean('remember')));
    }

    public function showTwoFactor(Request $request)
    {
        return $this->pendingUser($request) ? view('admin.two-factor') : $this->startAgain();
    }

    public function twoFactor(Request $request)
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return $this->startAgain();
        }
        $code = (string) $request->validate(['code' => ['required', 'string', 'max:20']])['code'];

        $step = Totp::verify($user->two_factor_secret, $code, $user->two_factor_last_step);
        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();
        } elseif (! $user->useRecoveryCode($code)) {
            $this->guard->failed((string) $request->ip(), $user->email, 'two-factor');
            if ($this->guard->blockReason((string) $request->ip())) {
                $request->session()->forget(self::PENDING);
            }

            return back()->withErrors(['code' => 'That code is not valid.']);
        }

        $remember = (bool) $request->session()->get(self::PENDING.'.remember');

        return redirect()->intended($this->signIn($request, $user, $remember));
    }

    public function passkeyOptions(Request $request, Passkeys $passkeys)
    {
        return response()->json($passkeys->loginOptions($request));
    }

    public function passkeyLogin(Request $request, Passkeys $passkeys)
    {
        $data = $request->validate([
            'id' => ['required', 'string', 'max:2000'],
            'clientDataJSON' => ['required', 'string', 'max:5000'],
            'authenticatorData' => ['required', 'string', 'max:5000'],
            'signature' => ['required', 'string', 'max:2000'],
        ]);

        try {
            $user = $passkeys->authenticate($request, $data['id'], $data['clientDataJSON'], $data['authenticatorData'], $data['signature']);
        } catch (\Throwable $e) {
            $this->guard->failed((string) $request->ip(), null, 'passkey');

            return response()->json(['message' => 'That passkey was not accepted.'], 422);
        }

        return response()->json(['redirect' => redirect()->intended($this->signIn($request, $user, $request->boolean('remember')))->getTargetUrl()]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(SecuritySettings::loginUrl());
    }

    private function signIn(Request $request, AdminUser $user, bool $remember): string
    {
        $request->session()->forget(self::PENDING);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $this->guard->succeeded((string) $request->ip(), $user->email);
        app(\App\Services\History\History::class)->login($user);

        return route('admin.dashboard');
    }

    /** The person who has passed the password step in this session, for ten minutes. */
    private function pendingUser(Request $request): ?AdminUser
    {
        $pending = $request->session()->get(self::PENDING);
        if (! $pending || time() - $pending['at'] > 600) {
            return null;
        }

        return AdminUser::find($pending['id']);
    }

    /** Without a password step there is nothing here, and a custom login URL must not be given away. */
    private function startAgain()
    {
        abort_if(SecuritySettings::loginPath() !== null, 404);

        return redirect()->route('admin.login');
    }
}
