<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Restoring, permanent deletion, accounts, security, settings and code snippets are for Admins, not Editors. */
class RequireAdminRole
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Only admins can do this.');

        return $next($request);
    }
}
