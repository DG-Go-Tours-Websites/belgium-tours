<?php

namespace App\Http\Middleware;

use App\Support\SecuritySettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** When Admin > Security demands two-factor sign-in, an admin without it can only reach their own security screen. */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SecuritySettings::requireTwoFactor() && ! $request->user()->hasTwoFactor() && ! $request->routeIs('admin.account.*', 'admin.logout')) {
            return redirect()->route('admin.account.show')->withErrors(['two_factor' => 'Set up two-factor sign-in to continue.']);
        }

        return $next($request);
    }
}
