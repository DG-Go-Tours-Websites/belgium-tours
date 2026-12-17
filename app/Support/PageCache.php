<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Stored copies of the public pages for visitors who are not signed in (see App\Http\Middleware\PageCache).
 * Why: every page view used to open a database connection, and the shared host refuses new connections when a few
 * dozen visitors arrive at once (HTTP 500, "SQLSTATE[HY000] [2002] Operation not permitted"). A stored copy needs no
 * database at all (sessions must be on the "file" driver for that: SESSION_DRIVER=file).
 */
class PageCache
{
    /** Routes that may be stored. Everything else (admin, forms, thank-you, the test home page...) is never stored. */
    public const ROUTES = [
        'home', 'packages.index', 'packages.show', 'tours.index', 'tours.show', 'destinations.index', 'destinations.show',
        'travel-styles.index', 'travel-styles.show', 'journal.index', 'journal.show', 'about', 'team', 'testimonials',
        'faqs', 'contact', 'terms', 'privacy', 'sitemap', 'robots',
    ];

    /** Query values the pages really use. Any other query value (including a long list of odd ones) is never stored. */
    public const QUERY = ['type', 'destination', 'experience', 'place'];

    /** Ad and tracking parameters: they only feed the tracking cookies, never the page, so they share one stored copy. */
    private const TRACKING = ['gclid', 'gbraid', 'wbraid', 'fbclid', 'msclkid', '_gl', 'gad_source', 'gad_campaignid', 'ref'];

    public const TOKEN = '__PAGECACHE_CSRF__';

    public static function enabled(): bool
    {
        return (bool) config('gotour.page_cache.enabled');
    }

    public static function ttl(): int
    {
        return max(30, (int) config('gotour.page_cache.ttl', 600));
    }

    /** Changes whenever something is saved in the admin, so every stored page counts as out of date. */
    public static function version(): string
    {
        try {
            return (string) Cache::get('pagecache.version', '1');
        } catch (\Throwable $e) {
            return '1';
        }
    }

    public static function flush(): void
    {
        try {
            Cache::forever('pagecache.version', (string) microtime(true));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** The cache key for this request, or null when this request must not be stored. */
    public static function keyFor(Request $request): ?string
    {
        $query = [];
        foreach ($request->query() as $name => $value) {
            $name = (string) $name;
            if (str_starts_with($name, 'utm_') || in_array($name, self::TRACKING, true)) {
                continue;
            }
            if (! in_array($name, self::QUERY, true) || ! is_string($value) || mb_strlen($value) > 60) {
                return null;
            }
            $query[$name] = $value;
        }
        ksort($query);

        return 'pagecache:'.md5($request->getSchemeAndHttpHost().'|'.$request->getPathInfo().'|'.http_build_query($query));
    }
}
