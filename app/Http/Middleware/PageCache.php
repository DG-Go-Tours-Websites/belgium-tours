<?php

namespace App\Http\Middleware;

use App\Support\PageCache as Pages;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves stored copies of the public pages to visitors who are not signed in, so a burst of visitors does not need a
 * database connection each. Runs last in the web group, so cookies, tracking and security headers still apply.
 *
 *  - Only GET requests of the routes in PageCache::ROUTES, no signed-in admin, nothing flashed (no form errors).
 *  - Each visitor still gets their own form security token (a placeholder is stored and replaced on the way out).
 *  - A copy is refreshed after ttl seconds or after any admin save; while one request refreshes it, the others are
 *    served the older copy, so a rush right after a refresh does not hit the database either.
 *  - Any admin change (a POST/PUT/DELETE that succeeds) marks every stored page as out of date.
 *  - Header X-Page-Cache says HIT, STALE, MISS or BYPASS.
 */
class PageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Pages::enabled()) {
            return $next($request);
        }

        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            $response = $next($request);
            $this->flushAfterAdminChange($request, $response);

            return $response;
        }

        $key = $this->eligibleKey($request);
        if ($key === null) {
            $response = $next($request);

            return in_array($request->route()?->getName(), Pages::ROUTES, true) ? $this->mark($response, 'BYPASS') : $response;
        }

        try {
            return $this->serve($request, $next, $key);
        } catch (\Throwable $e) {
            report($e); // a broken cache must never break the page: build it normally
            return $this->mark($next($request), 'BYPASS');
        }
    }

    private function serve(Request $request, Closure $next, string $key): Response
    {
        $entry = Cache::get($key);
        $fresh = is_array($entry) && $entry['v'] === Pages::version() && (now()->getTimestamp() - $entry['t']) < Pages::ttl();

        if ($fresh) {
            return $this->respond($entry, 'HIT');
        }

        $lock = Cache::lock($key.':lock', 30);

        if (is_array($entry)) {
            // Out of date: one request rebuilds it, everyone else gets the older copy meanwhile.
            if (! $lock->get()) {
                return $this->respond($entry, 'STALE');
            }

            return $this->build($request, $next, $key, $lock);
        }

        // Nothing stored yet: let one request build it and the rest wait a moment for it instead of all hitting the database.
        if ($lock->get()) {
            return $this->build($request, $next, $key, $lock);
        }
        try {
            $lock->block(3);
            $lock->release();
        } catch (LockTimeoutException $e) {
            // still being built: fall through and build it ourselves
        }
        $entry = Cache::get($key);
        if (is_array($entry)) {
            return $this->respond($entry, 'HIT');
        }

        return $this->build($request, $next, $key, null);
    }

    private function build(Request $request, Closure $next, string $key, $lock): Response
    {
        $version = Pages::version(); // read BEFORE rendering: a save during the render makes this copy count as old
        try {
            $response = $next($request);
            $this->store($request, $response, $key, $version);
        } finally {
            $lock?->release();
        }

        return $response->getStatusCode() === 200 ? $this->mark($response, 'MISS') : $response;
    }

    private function store(Request $request, Response $response, string $key, string $version): void
    {
        $type = (string) $response->headers->get('Content-Type');
        if ($response->getStatusCode() !== 200 || ! preg_match('#^(text/html|application/xml|text/xml|text/plain)#', $type)) {
            return;
        }
        $body = (string) $response->getContent();
        $token = $request->hasSession() ? $request->session()->token() : null;
        if ($token) {
            $body = str_replace($token, Pages::TOKEN, $body);
        }
        Cache::put($key, ['v' => $version, 't' => now()->getTimestamp(), 'type' => $type, 'body' => $body], 86400);
    }

    private function respond(array $entry, string $state): Response
    {
        $body = $entry['body'];
        if (str_contains($body, Pages::TOKEN)) {
            $body = str_replace(Pages::TOKEN, (string) csrf_token(), $body);
        }

        return $this->mark(new \Illuminate\Http\Response($body, 200, ['Content-Type' => $entry['type']]), $state);
    }

    private function mark(Response $response, string $state): Response
    {
        $response->headers->set('X-Page-Cache', $state);

        return $response;
    }

    /** The key for this request when it may be stored/served from the cache, otherwise null. */
    private function eligibleKey(Request $request): ?string
    {
        $route = $request->route()?->getName();
        if (! $route || ! in_array($route, Pages::ROUTES, true) || $request->method() !== 'GET') {
            return null;
        }
        if (auth()->check()) {
            return null; // a signed-in admin always sees the live page (no database query for a visitor without a session login)
        }
        if ($request->hasSession()) {
            $session = $request->session();
            if (count((array) $session->get('_flash.old', [])) > 0 || $session->has('errors')) {
                return null; // this visitor has a message or form errors waiting
            }
        }

        return Pages::keyFor($request);
    }

    /** Saving, deleting or toggling anything in the admin marks every stored page as out of date. */
    private function flushAfterAdminChange(Request $request, Response $response): void
    {
        $route = (string) $request->route()?->getName();
        if (! str_starts_with($route, 'admin.') || $response->getStatusCode() >= 400) {
            return;
        }
        if (preg_match('/login|logout|two-factor|passkey|attempt/', $route)) {
            return;
        }
        if ($request->hasSession() && $request->session()->has('errors')) {
            return; // the save was refused (form errors): nothing changed
        }
        Pages::flush();
    }
}
