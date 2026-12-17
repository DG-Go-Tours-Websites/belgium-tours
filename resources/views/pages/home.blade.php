@extends('layouts.app')

{{-- Home page. This is the redesigned layout (it was the "Homepage Test" trial): contact strip + mega-menu header (partials/header-test), photo hero with the quiz card,
     feature strip, tailor-made, tour type cards, package carousels, why choose us, stress-free band, testimonials with video, destinations, payments band, plan band and the
     matching footer (partials/footer-test). Same data and copy as before (Admin > Pages > Home). The previous design is kept at /homepage-test (noindex). --}}
@section('title', $page->seo_title ?: $page->title)
@section('description', (string) ($page->meta_description ?? ''))
@section('hero', '1')
@if($page->noindex)@section('noindex', '1')@endif
@section('header_view', 'partials.header-test')
@section('footer_view', 'partials.footer-test')
@section('footer_flush', '1')
@push('preload')
    @php $first = \App\Support\HomeContent::slides($page)[0]['image']; @endphp
    <link rel="preload" as="image" href="{{ asset($first.'-1280.webp') }}" imagesrcset="{{ collect([480, 800, 1280, 1600])->map(fn ($w) => asset($first.'-'.$w.'.webp').' '.$w.'w')->implode(', ') }}" imagesizes="(max-width: 1023px) 110vw, 100vw" fetchpriority="high">
@endpush

@section('content')
@php
    $c = fn ($k) => $page->block($k);
    $h = fn ($k) => \App\Support\HomeContent::get($k);

    $headline = \App\Support\Heading::titleCase(trim($h('hero_h1')));
    $slides = \App\Support\HomeContent::slides($page);

    $nTours = fn ($n) => $n === 1 ? '1 tour' : $n.' tours';
    $why = trim($c('why_heading') ?: 'Every journey, personally crafted.');
@endphp

{{-- 1. HERO: photo slideshow; pill, two-line headline with a short accent bar, text and highlights on the left; the quiz card on the right --}}
@php
    [$hl1, $hl2] = str_contains($headline, ',') ? array_map('trim', explode(',', $headline, 2)) : [$headline, null];
    if ($hl2 === null) { $w = explode(' ', $headline); $half = (int) ceil(count($w) / 2); $hl1 = implode(' ', array_slice($w, 0, $half)); $hl2 = implode(' ', array_slice($w, $half)); } else { $hl1 .= ','; }
@endphp
<section class="relative isolate -mt-[4.5rem] flex min-h-[44rem] flex-col overflow-hidden bg-ink text-white lg:-mt-[8rem] lg:min-h-[50rem]">
    <div class="hero-slides absolute inset-0 z-0 overflow-hidden bg-ink" data-count="{{ count($slides) }}">
        @foreach($slides as $slide)
            @if($loop->first)
                <x-photo :base="$slide['image']" :alt="$slide['alt']" sizes="(max-width: 1023px) 110vw, 100vw" :ratio="[1600, 900]" :eager="true" style="object-position: {{ \App\Support\HomeContent::focus($slide['image']) ?? '50% 50%' }}" class="{{ count($slides) > 1 ? 'hero-slide hero-slide-1' : 'hero-single' }} absolute inset-0 size-full" />
            @else
                <x-photo :base="$slide['image']" :alt="$slide['alt']" sizes="(max-width: 1023px) 110vw, 100vw" :ratio="[1600, 900]" fetchpriority="low" :defer="true" style="object-position: {{ \App\Support\HomeContent::focus($slide['image']) ?? '50% 50%' }}" class="hero-slide hero-slide-{{ $loop->iteration }} absolute inset-0 size-full" />
            @endif
        @endforeach
    </div>
    <div class="absolute inset-0 z-[1] bg-gradient-to-b from-ink/33 to-ink/26"></div>

    <div class="container-wide relative z-10 grid w-full flex-1 items-end gap-10 pb-12 pt-[calc(4.5rem+2.5rem)] lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:gap-14 lg:pb-14 lg:pt-[calc(8rem+1.5rem)]">
        <div class="lg:pt-24 max-sm:text-center">
            <p class="hero-rise inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-sm font-medium text-ink shadow-card max-sm:hidden">@icon('star', 'size-4 text-amber-deep') {{ $h('hero_pill') }}</p>
            <h1 class="on-dark hero-rise mt-6 [text-shadow:0_2px_4px_rgb(0_0_0/0.45),0_4px_24px_rgb(0_0_0/0.5)] font-serif text-[2.65rem] font-medium leading-[1.05] !text-white sm:text-6xl lg:text-[4.25rem]">
                {{ $hl1 }}<br><span class="relative inline-block text-white">{{ $hl2 }}
                    {{-- Brush-style underline under the second line: a slightly rising stroke (about 6-8px at its thickest) that is thickest at the left and tapers to a point on the right, in the exact orange #FF7518 (the amber token) --}}
                    <svg viewBox="0 0 300 14" preserveAspectRatio="none" class="pointer-events-none absolute left-0 top-full -mt-1 h-3 w-full text-amber max-sm:left-1/2 max-sm:w-[72%] max-sm:-translate-x-1/2 sm:h-3.5 lg:-mt-0.5 lg:h-4" fill="currentColor" aria-hidden="true"><path d="M1 6.5C70 3 190 1 299 1.4 193 4.6 78 10.6 1 13Z"/></svg>
                </span>
            </h1>
            <p class="hero-rise hero-rise-2 mt-9 max-w-xl text-lg text-white [text-shadow:0_2px_4px_rgb(0_0_0/0.45),0_4px_24px_rgb(0_0_0/0.5)] max-sm:hidden sm:text-xl">{{ $h('hero_sub') }}</p>
            @if($h('hero_button_label'))
                <div class="hero-rise hero-rise-2 mt-7">
                    @if($h('hero_button_link'))<x-button square variant="cta" size="lg" icon="arrow-right" :href="$h('hero_button_link')">{{ $h('hero_button_label') }}</x-button>
                    @else<x-button square variant="cta" size="lg" icon="arrow-right" @click="$store.modal.open()">{{ $h('hero_button_label') }}</x-button>@endif
                </div>
            @endif

        </div>
        <div class="hero-rise hero-rise-2 w-full lg:max-w-[32rem] lg:justify-self-end">
            @include('partials.quiz-light')
        </div>
    </div>
</section>
{{-- 2. FEATURE STRIP (layout copied from the client's reference): white band, four items, each a square icon tile with the title and a two-line description beside it, thin dividers between items --}}
@php
    $strip = collect(['wallet', 'flag', 'shield', 'headset'])->map(fn ($icon, $i) => [$icon, $h('strip_'.($i + 1).'_title'), $h('strip_'.($i + 1).'_text')]);
@endphp
<section class="relative z-10 bg-white max-md:hidden" aria-label="Why travel with us">
    <div class="container-wide grid gap-y-8 py-9 sm:grid-cols-2 xl:grid-cols-4 lg:py-10">
        @foreach($strip as [$ic, $title, $text])
            <div class="flex items-start gap-3 {{ $loop->first ? 'xl:pr-5' : ($loop->last ? 'xl:border-l xl:border-ink/15 xl:pl-5' : 'xl:border-l xl:border-ink/15 xl:px-5') }}">
                <span class="grid size-12 shrink-0 place-items-center bg-slate text-aqua-light">@icon($ic, 'size-6')</span>
                <div class="min-w-0">
                    <h3 class="font-display text-lg leading-snug text-ink xl:text-xl xl:whitespace-nowrap">{{ $title }}</h3>
                    <p class="mt-1 text-[0.95rem] leading-snug text-slate">{{ $text }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
{{-- 3. ABOUT / TAILOR-MADE: big photo with a small overlapping one, copy and checklist --}}
<section x-ignore data-lazy-alpine class="cv-auto bg-ivory py-16 max-md:hidden sm:py-24" aria-labelledby="ht-about">
    <div class="container-wide grid items-center gap-12 lg:grid-cols-[0.95fr_1.05fr] lg:gap-20">
        <div class="relative pb-10 pr-8 sm:pr-14">
            <div class="relative aspect-[4/5] overflow-hidden shadow-card">
                @php [$big, $bigAlt] = \App\Support\HomeContent::image('tailor_image'); [$small, $smallAlt] = \App\Support\HomeContent::image('tailor_image_small'); @endphp
                <x-photo :base="$big" :alt="$bigAlt" :widths="[480, 800, 1280, 1600]" sizes="(min-width:1024px) 520px, 80vw" fetchpriority="low" :ratio="[1600, 900]" class="absolute inset-0 size-full" />
            </div>
            <div class="absolute bottom-0 right-0 aspect-square w-2/5 overflow-hidden border-4 border-ivory shadow-lift">
                <x-photo :base="$small" :alt="$smallAlt" :widths="[480, 800]" sizes="240px" fetchpriority="low" :ratio="[1600, 900]" class="absolute inset-0 size-full" />
            </div>
        </div>
        <div>
            @include('partials.ht-eyebrow', ['label' => $c('why_eyebrow') ?: 'Tailor-made in Belgium'])
            <h2 id="ht-about" class="mt-5 font-serif text-heading">@heading($why)</h2>
            <p class="mt-5 text-lg leading-relaxed text-slate">{{ $c('why_sub') }}</p>
            <ul class="mt-7 space-y-4">
                @foreach([1, 2, 3] as $n)
                    @if($c("why_{$n}_title"))
                        <li class="flex items-start gap-3">
                            <span class="mt-1 grid size-6 shrink-0 place-items-center rounded-full bg-aqua text-ink">@icon('check', 'size-3.5')</span>
                            <div><h3 class="font-serif text-xl font-normal leading-snug">{{ $c("why_{$n}_title") }}</h3><p class="mt-0.5 text-[0.95rem] text-slate">{{ $c("why_{$n}_text") }}</p></div>
                        </li>
                    @endif
                @endforeach
            </ul>
            <div class="mt-8"><x-button square variant="cta" size="lg" icon="arrow-right" @click="$store.modal.open()">Get a Quote</x-button></div>
        </div>
    </div>
</section>

{{-- 4. CHOOSE YOUR JOURNEY (card layout copied from the client's reference): heading block, then a full-width, edge-to-edge row of three equal photo cards.
     Each card: title, one-line tagline, a small uppercase "Best for" line and an outlined square "Get a Quote" button, all bottom-left over the photo. --}}
<section x-ignore data-lazy-alpine class="cv-auto bg-white pb-16 pt-16 sm:pb-24 sm:pt-24" aria-labelledby="ht-ways">
    <div class="container-page">
        <div class="mx-auto max-w-4xl text-center">
            @include('partials.ht-eyebrow', ['label' => $h('ways_eyebrow'), 'center' => true])
            <h2 id="ht-ways" class="mt-5 font-serif text-heading md:whitespace-nowrap">@heading($h('ways_heading'))</h2>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-slate">{{ $h('ways_sub') }}</p>
        </div>
    </div>
    {{-- Phones: a swipeable scroll-snap carousel (one card at a time, the next card peeks 20px in from the right) with dots; from md up: the three equal columns --}}
    <div class="mt-12" x-data="pageCarousel()">
    <div x-ref="track" @scroll.passive="update()" tabindex="0" aria-label="Ways to travel, swipe to see more" class="relative flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pr-8 [scrollbar-width:none] motion-reduce:scroll-auto md:grid md:snap-none md:grid-cols-2 xl:grid-cols-4 md:gap-5 md:overflow-visible md:pr-0 [&::-webkit-scrollbar]:hidden">
        @foreach($tourTypes as $t)
            @include('partials.tour-type-card', ['t' => $t, 'cls' => 'w-[calc(100vw-2rem)] shrink-0 snap-start md:w-auto md:shrink'])
        @endforeach
    </div>
    {{-- Pagination dots (same pills as the package carousels), phones only --}}
    <div x-show="pages > 1" x-cloak class="mt-6 md:hidden">
        <div class="flex items-center justify-center gap-4">
            <button type="button" @click="prev()" :disabled="page === 0" aria-label="Previous card" class="grid size-11 place-items-center rounded-full border-2 border-ink/25 text-ink transition hover:border-ink hover:bg-ink hover:text-cream disabled:pointer-events-none disabled:opacity-30">@icon('arrow-right', 'size-5 rotate-180')</button>
            <div class="flex items-center gap-0" role="group" aria-label="Choose a card">
                <template x-for="p in pages" :key="p">
                    <button type="button" @click="go(p - 1)" :aria-label="'Card ' + p" :aria-current="page === p - 1 ? 'true' : null" class="group grid h-6 place-items-center" :class="page === p - 1 ? 'w-14' : 'w-6'"><span class="block h-2 rounded-full transition-all duration-300" :class="page === p - 1 ? 'w-12 bg-amber' : 'w-2.5 bg-ink/20 group-hover:bg-ink/40'"></span></button>
                </template>
            </div>
            <button type="button" @click="next()" :disabled="page >= pages - 1" aria-label="Next card" class="grid size-11 place-items-center rounded-full border-2 border-ink/25 text-ink transition hover:border-ink hover:bg-ink hover:text-cream disabled:pointer-events-none disabled:opacity-30">@icon('arrow-right', 'size-5')</button>
        </div>
        <p class="mt-2 text-center text-xs font-semibold uppercase tracking-[0.2em] text-slate" aria-live="polite"><span x-text="page + 1"></span> / <span x-text="pages"></span></p>
    </div>
    </div>
</section>
{{-- 5. PACKAGES: one swipeable carousel per tour type (3 cards per view on desktop, 2 on tablet, 1 on mobile), page indicator, no autoplay --}}
<section x-ignore data-lazy-alpine class="cv-auto bg-ivory py-16 sm:py-24" aria-labelledby="ht-packages">
    <div class="container-wide space-y-16">
        <div class="mx-auto max-w-2xl text-center">
            @include('partials.ht-eyebrow', ['label' => $h('packages_eyebrow'), 'center' => true])
            <h2 id="ht-packages" class="mt-5 font-serif text-heading">@heading($h('packages_heading'))</h2>
        </div>
        @foreach($tourTypes as $t)
            @if($t->packages->isNotEmpty())
                <div x-data="pageCarousel()" role="region" aria-roledescription="carousel" aria-label="{{ $t->name }} trips">
                    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-ink/15 pb-4">
                        <h3 class="flex items-center gap-3 whitespace-nowrap font-display text-xl sm:text-3xl"><svg viewBox="0 0 15 13" class="h-[1.15rem] w-[1.35rem] shrink-0 rounded-[3px] shadow-sm ring-1 ring-ink/10" role="img" aria-label="Belgium flag"><rect width="5" height="13" fill="#000"/><rect x="5" width="5" height="13" fill="#FAE042"/><rect x="10" width="5" height="13" fill="#ED2939"/></svg><span>{{ \App\Support\HomeContent::get('packages_label_'.str_replace('-', '_', $t->slug)) ?: $t->name.' Packages' }}</span></h3>
                        <a href="{{ route('tours.show', $t->slug) }}" class="inline-flex min-h-11 items-center gap-2 border-2 border-ink px-5 text-sm font-semibold hover:bg-ink hover:text-cream max-sm:hidden">View all @icon('arrow-right', 'size-4')</a>
                    </div>
                    <div x-ref="track" @scroll.passive="update()" @keydown.arrow-left.prevent="prev()" @keydown.arrow-right.prevent="next()" tabindex="0" aria-label="{{ $t->name }} packages, swipe or use the arrows"
                         class="relative mt-8 flex snap-x snap-mandatory items-stretch gap-3 overflow-x-auto scroll-smooth pb-4 max-sm:after:w-5 max-sm:after:shrink-0 max-sm:after:content-[''] sm:gap-6 [scrollbar-width:none] motion-reduce:scroll-auto [&::-webkit-scrollbar]:hidden">
                        @foreach($t->packages as $package)
                            <div class="flex w-[calc(100%-2rem)] shrink-0 snap-start sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)] [&>*]:w-full" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}">
                                @include('partials.package-card', ['package' => $package, 'square' => true])
                            </div>
                        @endforeach
                    </div>

                    {{-- Pagination: round arrows either side of a row of pill segments (the current page stretches and turns amber), plus a counter --}}
                    <div x-show="pages > 1" x-cloak class="mt-6 flex items-center justify-center gap-4">
                        <button type="button" @click="prev()" :disabled="page === 0" aria-label="Previous page"
                                class="grid size-11 place-items-center rounded-full border-2 border-ink/25 text-ink transition hover:border-ink hover:bg-ink hover:text-cream disabled:pointer-events-none disabled:opacity-30">@icon('arrow-right', 'size-5 rotate-180')</button>
                        <div class="flex items-center gap-0" role="group" aria-label="Choose a page">
                            <template x-for="p in pages" :key="p">
                                <button type="button" @click="go(p - 1)" :aria-label="'Page ' + p" :aria-current="page === p - 1 ? 'true' : null"
                                        class="group grid h-6 place-items-center" :class="page === p - 1 ? 'w-14' : 'w-6'"><span class="block h-2 rounded-full transition-all duration-300" :class="page === p - 1 ? 'w-12 bg-amber' : 'w-2.5 bg-ink/20 group-hover:bg-ink/40'"></span></button>
                            </template>
                        </div>
                        <button type="button" @click="next()" :disabled="page >= pages - 1" aria-label="Next page"
                                class="grid size-11 place-items-center rounded-full border-2 border-ink/25 text-ink transition hover:border-ink hover:bg-ink hover:text-cream disabled:pointer-events-none disabled:opacity-30">@icon('arrow-right', 'size-5')</button>
                    </div>
                    <p x-show="pages > 1" x-cloak class="mt-2 text-center text-xs font-semibold uppercase tracking-[0.2em] text-slate" aria-live="polite"><span x-text="page + 1"></span> / <span x-text="pages"></span></p>
                    {{-- Phones only: the "View all" link moves from the heading row to below the carousel --}}
                    <a href="{{ route('tours.show', $t->slug) }}" class="mx-auto mt-5 flex min-h-10 w-fit items-center justify-center gap-2 border-2 border-ink px-5 text-xs font-semibold uppercase tracking-[0.12em] hover:bg-ink hover:text-cream sm:hidden">View all packages @icon('arrow-right', 'size-4')<span class="sr-only"> {{ $t->name }}</span></a>
                </div>
            @endif
        @endforeach
    </div>
</section>
{{-- 6. WHY CHOOSE US: shared with About Us --}}
@include('partials.home-why-choose')

@include('partials.page-stress-free')
@include('partials.page-payments')
@include('partials.page-testimonials')
{{-- 9. GALLERY: six place photos --}}
<section x-ignore data-lazy-alpine class="cv-auto bg-ivory py-16 sm:py-24" aria-labelledby="ht-dest">
    <div class="container-wide">
        <div class="mx-auto max-w-2xl text-center">
            @include('partials.ht-eyebrow', ['label' => $h('dest_eyebrow'), 'center' => true])
            <h2 id="ht-dest" class="mt-5 font-serif text-heading">@heading($h('dest_title'))</h2>
        </div>
        {{-- Six tiles in a staggered grid (layout in app.css, .gal-grid). Photos, names and order: Admin > Pages > Homepage.
             A tile whose name is a destination links to that destination's tours. The name shows on hover and focus, and always on touch screens. --}}
        @php $places = $experiences->keyBy(fn ($e) => mb_strtolower($e->name)); @endphp
        <ul class="gal-grid mt-12" aria-label="Places to see in Belgium">
            @foreach(\App\Support\HomeContent::gallery($page) as $tile)
                @php $place = $places->get(mb_strtolower(trim($tile['name']))); @endphp
                <li class="gal-tile">
                    <{{ $place ? 'a' : 'div' }} @if($place) href="{{ route('packages.index', ['experience' => $place->slug]) }}" @else tabindex="0" @endif class="gal-link">
                        <x-photo :base="$tile['image']" :alt="$tile['name']" sizes="(min-width:1024px) 33vw, 50vw" fetchpriority="low" :ratio="[1600, 1067]" class="absolute inset-0 size-full" style="object-position: {{ $place && $place->image === $tile['image'] ? ($place->image_focus ?: '50% 50%') : '50% 50%' }}" />
                        <span class="gal-cap" aria-hidden="true"><span>{{ $tile['name'] }}</span></span>
                    </{{ $place ? 'a' : 'div' }}>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- 10. PLAN YOUR TRIP (layout copied from the client's reference): pale band, centred label, heading, intro, three small reassurance points, one button,
     and a faded skyline silhouette along the bottom edge (Belgian step gables and belfries instead of mountains) --}}
<section x-ignore data-lazy-alpine class="cv-auto relative isolate overflow-hidden bg-white py-16 sm:py-24" aria-labelledby="ht-plan">
    <div class="absolute inset-0 -z-20 bg-sky-soft/55" aria-hidden="true"></div>
    <div class="container-wide text-center">
        @include('partials.ht-eyebrow', ['label' => $h('plan_eyebrow'), 'center' => true])
        <h2 id="ht-plan" class="mt-5 font-serif text-heading">@heading($h('plan_heading'))</h2>
        <p class="mx-auto mt-5 max-w-2xl text-lg text-ink">{{ $h('plan_text') }}</p>
        <ul class="mt-7 flex flex-wrap items-center justify-center gap-x-7 gap-y-2 text-sm text-ink">
            <li class="inline-flex items-center gap-2">@icon('lock', 'size-4 text-amber-deep') {{ $h('plan_point_1') }}</li>
            <li class="inline-flex items-center gap-2">@icon('circle-check', 'size-4 text-amber-deep') {{ $h('plan_point_2') }}</li>
            <li class="inline-flex items-center gap-2">@icon('shield', 'size-4 text-amber-deep') {{ $h('plan_point_3') }}</li>
        </ul>
        <div class="mt-8"><x-button square variant="cta" size="lg" @click="$store.modal.open()">Get a Quote</x-button></div>
    </div>
    <svg viewBox="0 0 1440 120" preserveAspectRatio="xMidYMax slice" class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-28 w-full text-aqua/60 [mask-image:linear-gradient(to_bottom,#000_45%,transparent)] sm:h-36" fill="currentColor" aria-hidden="true"><path d="M0 120 V90 L0 75 V68 H11 V61 H18 V54 H25 V47 H32 V40 H39 V47 H46 V54 H53 V61 H60 V68 H67 V75 H74 V75 H78 L78 74 V67 H89 V60 H96 V53 H103 V46 H110 V53 H117 V60 H124 V67 H131 V74 H138 V74 H142 L142 71 V64 H153 V57 H160 V50 H167 V43 H174 V36 H181 V43 H188 V50 H195 V57 H202 V64 H209 V71 H216 V71 H220 L220 67 H228 V63 L238 33 L248 63 V67 H256 L256 67 H264 V63 L274 33 L284 63 V67 H292 L292 79 V72 H303 V65 H310 V58 H317 V51 H324 V44 H331 V51 H338 V58 H345 V65 H352 V72 H359 V79 H366 V79 H370 L370 70 H378 V66 L388 36 L398 66 V70 H406 L406 80 H414 V76 L424 46 L434 76 V80 H442 L442 83 V76 H453 V69 H460 V62 H467 V55 H474 V62 H481 V69 H488 V76 H495 V83 H502 V83 H506 L506 86 V79 H517 V72 H524 V65 H531 V58 H538 V65 H545 V72 H552 V79 H559 V86 H566 V86 H570 L570 80 H578 V76 L588 46 L598 76 V80 H606 L606 73 V66 H617 V59 H624 V52 H631 V45 H638 V38 H645 V45 H652 V52 H659 V59 H666 V66 H673 V73 H680 V73 H684 L684 84 V77 H695 V70 H702 V63 H709 V70 H716 V77 H723 V84 H730 V84 H734 L734 72 V65 H745 V58 H752 V51 H759 V58 H766 V65 H773 V72 H780 V72 H784 L784 70 V63 H795 V56 H802 V49 H809 V42 H816 V49 H823 V56 H830 V63 H837 V70 H844 V70 H848 L848 61 H856 V57 L866 27 L876 57 V61 H884 L884 76 V69 H895 V62 H902 V55 H909 V62 H916 V69 H923 V76 H930 V76 H934 L934 59 H942 V55 L952 25 L962 55 V59 H970 L970 84 V77 H981 V70 H988 V63 H995 V56 H1002 V49 H1009 V56 H1016 V63 H1023 V70 H1030 V77 H1037 V84 H1044 V84 H1048 L1048 74 V67 H1059 V60 H1066 V53 H1073 V46 H1080 V39 H1087 V46 H1094 V53 H1101 V60 H1108 V67 H1115 V74 H1122 V74 H1126 L1126 63 H1134 V59 L1144 29 L1154 59 V63 H1162 L1162 60 H1170 V56 L1180 26 L1190 56 V60 H1198 L1198 80 V73 H1209 V66 H1216 V59 H1223 V52 H1230 V59 H1237 V66 H1244 V73 H1251 V80 H1258 V80 H1262 L1262 78 V71 H1273 V64 H1280 V57 H1287 V64 H1294 V71 H1301 V78 H1308 V78 H1312 L1312 84 V77 H1323 V70 H1330 V63 H1337 V70 H1344 V77 H1351 V84 H1358 V84 H1362 L1362 72 H1370 V68 L1380 38 L1390 68 V72 H1398 L1398 76 V69 H1409 V62 H1416 V55 H1423 V48 H1430 V41 H1437 V48 H1444 V55 H1451 V62 H1458 V69 H1465 V76 H1472 V76 H1476 V120 Z"/></svg>
</section>
@endsection
