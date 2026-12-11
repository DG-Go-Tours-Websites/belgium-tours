<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\History;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => AdminUser::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new AdminUser]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:admin_users,email'],
            'password' => ['required', 'confirmed', Password::defaults(), $this->notPersonal($request)],
            'role' => ['sometimes', Rule::in(array_keys(AdminUser::ROLES))],
        ]);
        app(History::class)->track('admin_user', null, fn () => AdminUser::create($data));

        return redirect()->route('admin.users.index')->with('status', 'Admin added.');
    }

    public function edit(AdminUser $user)
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, AdminUser $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('admin_users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::defaults(), $this->notPersonal($request)],
            'role' => ['sometimes', Rule::in(array_keys(AdminUser::ROLES))],
        ]);
        // Nobody takes away their own admin role, so there is always someone who can manage the site.
        if ($user->is($request->user()) && ($data['role'] ?? $user->role) !== $user->role) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        app(History::class)->track('admin_user', $user, fn () => $user->update($data));

        return redirect()->route('admin.users.index')->with('status', 'Admin saved.');
    }

    public function destroy(Request $request, AdminUser $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }
        if (AdminUser::count() <= 1) {
            return back()->withErrors(['user' => 'You cannot delete the last admin.']);
        }
        app(History::class)->track('admin_user', $user, fn () => $user->delete(), 'deleted');

        return back()->with('status', 'Admin removed.');
    }

    /** For a colleague who lost their phone: removes their authenticator and passkeys so they can sign in again. */
    public function resetTwoFactor(Request $request, AdminUser $user)
    {
        $request->validate(['current_password' => ['required', 'current_password']], [
            'current_password.*' => 'Enter your own password to confirm.',
        ]);
        app(History::class)->track('admin_user', $user, function () use ($user) {
            $user->clearTwoFactor();
            $user->passkeys()->delete();
        });

        return back()->with('status', 'Two-factor sign-in and passkeys removed for '.$user->name.'.');
    }

    /** A password must not contain the person's own name or email name. */
    private function notPersonal(Request $request): \Closure
    {
        return function ($attribute, $value, $fail) use ($request) {
            $parts = preg_split('/[\s._+-]+/', strtolower($request->input('name').' '.strstr((string) $request->input('email'), '@', true)));
            foreach ($parts as $part) {
                if (strlen($part) >= 4 && str_contains(strtolower((string) $value), $part)) {
                    $fail('The password must not contain your name or email address.');

                    return;
                }
            }
        };
    }
}
