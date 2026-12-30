<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Page;

class SitemapController extends Controller
{
    public function sitemap()
    {
        // A list page changed when its own text (the page record) or anything it lists changed, never "now": a fresh date on every
        // fetch tells search engines that everything changes constantly and teaches them to ignore the dates.
        $page = fn (string $slug) => Page::bySlug($slug)?->updated_at;
        $latest = fn (...$dates) => collect($dates)->filter()->max();
        $packages = Package::published()->where('noindex', false)->max('updated_at');
        $tourTypes = \App\Models\TourType::active()->max('updated_at');
        $destinations = \App\Models\Experience::active()->max('updated_at');
        $styles = \App\Models\TravelStyle::active()->max('updated_at');
        $posts = \App\Models\Post::published()->max('updated_at'); // the list page shows every published article
        $faqs = \App\Models\Faq::active()->max('updated_at');
        $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v) : null;

        $urls = [
            [route('home'), $latest($page('home'), $dt($packages), $dt($tourTypes), $dt($posts), $dt($destinations))],
            [route('packages.index'), $latest($page('packages'), $dt($packages))],
            [route('tours.index'), $latest($page('tours'), $dt($tourTypes))],
            [route('destinations.index'), $latest($page('destinations'), $dt($destinations))],
            [route('travel-styles.index'), $latest($page('travel-styles'), $dt($styles))],
            [route('journal.index'), $latest($page('journal'), $dt($posts))],
            [route('faqs'), $latest($page('faqs'), $dt($faqs))],
        ];

        // Sample (placeholder) team and testimonials stay out of the sitemap until real ones exist.
        if (\App\Models\TeamMember::active()->where('is_placeholder', false)->exists() && ! Page::bySlug('team')?->noindex) {
            $urls[] = [route('team'), $latest($page('team'), $dt(\App\Models\TeamMember::active()->max('updated_at')))];
        }
        if (\App\Models\Testimonial::active()->where('is_placeholder', false)->exists() && ! Page::bySlug('testimonials')?->noindex) {
            $urls[] = [route('testimonials'), $latest($page('testimonials'), $dt(\App\Models\Testimonial::active()->max('updated_at')))];
        }

        foreach (\App\Models\TourType::active()->get() as $t) {
            $urls[] = [route('tours.show', $t->slug), $t->updated_at];
        }

        foreach (\App\Models\Experience::active()->get() as $d) {
            $urls[] = [route('destinations.show', $d->slug), $d->updated_at];
        }
        foreach (\App\Models\TravelStyle::active()->get() as $s) {
            $urls[] = [route('travel-styles.show', $s->slug), $s->updated_at];
        }

        foreach (\App\Models\Post::published()->where('is_placeholder', false)->get() as $post) {
            $urls[] = [route('journal.show', $post->slug), $post->updated_at];
        }

        foreach (Page::where('noindex', false)->whereIn('slug', ['about', 'contact', 'terms', 'privacy'])->get() as $p) {
            $urls[] = [route($p->slug), $p->updated_at];
        }

        foreach (Package::published()->where('noindex', false)->get() as $pkg) {
            $urls[] = [route('packages.show', $pkg->slug), $pkg->updated_at];
        }

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    public function robots()
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /thank-you\nAllow: /\n\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body)->header('Content-Type', 'text/plain');
    }
}
