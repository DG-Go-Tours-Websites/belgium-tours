<?php

namespace App\Http\Middleware;

use App\Support\SecuritySettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only one address answers as the sign-in page. With a custom login URL set, /admin/login is a plain 404; without
 * one, the catch-all {door} route is.
 */
class LoginDoor
{
    public function handle(Request $request, Closure $next): Response
    {
        $door = $request->route('door');
        $custom = SecuritySettings::loginPath();
        abort_unless($door === $custom, 404);
        // Controllers do not take the door as an argument.
        $request->route()->forgetParameter('door');

        return $next($request);
    }
}
