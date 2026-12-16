@extends('layouts.app')

@section('title', $package->seo_title ?: $package->title.' | '.$site->brand)
@section('description', $package->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $package->summary), 155))
@section('hero', '1')
@section('footer_flush', '1')
@if($package->noindex)@section('noindex', '1')@endif
@if($package->social_image)@section('og_image', asset($package->social_image))@elseif($package->hero_image)@section('og_image', asset($package->hero_image.'-1600.webp'))@endif

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Packages', 'item' => route('packages.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $package->title, 'item' => route('packages.show', $package->slug)],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'TouristTrip',
        'name' => $package->title,
        'description' => strip_tags((string) $package->summary),
        'image' => $package->hero_image ? asset($package->hero_image.'-1600.webp') : null,
        'touristType' => $package->tourType?->name,
        'provider' => ['@type' => 'TravelAgency', 'name' => $site->brand],
        'offers' => $package->price_from ? ['@type' => 'Offer', 'price' => (string) $package->price_from, 'priceCurrency' => $package->currency, 'availability' => 'https://schema.org/InStock'] : null,
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @if($package->faqs)
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'FAQPage',
        'mainEntity' => collect($package->faqs)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]])->values(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('content')
{{-- Same photo hero as the other pages: headline and trip facts on the left, the main quiz form on the right. The enquiry stays linked to this package. --}}
@push('hero-extra')
    {{-- The trip chips and the price are hidden on phones (below 640px), visible from sm up --}}
    <ul class="hero-rise hero-rise-2 mt-6 flex flex-wrap gap-2 text-sm font-bold text-ink max-sm:hidden">
        <li class="rounded-full bg-amber px-3 py-1.5">{{ $package->nights > 0 ? $package->nights.' nights' : '1 day' }}</li>
        @if($package->tourType)<li class="rounded-full bg-sky px-3 py-1.5">{{ $package->tourType->name }}</li>@endif
        @if($package->destination)<li class="rounded-full bg-cream px-3 py-1.5">{{ $package->destination->name }}</li>@endif
    </ul>
    <div class="hero-rise hero-rise-2 mt-6 max-sm:hidden">
        <p><span class="font-serif text-3xl text-amber">{{ $package->priceLabel() }}</span> <span class="block text-sm text-white/85">per person, based on the trip as described</span></p>
    </div>
@endpush
@include('partials.quiz-hero', [
    'heroTitle' => $package->title,
    'heroText' => '',
    'heroImage' => $package->hero_image ?: 'images/photos/bruges-market',
    'heroAlt' => $package->hero_image ? ($package->hero_image_alt ?: $package->title) : '',
    'crumb' => $package->title,
    'hideCrumbOnPhones' => true,
    'heroLongTitle' => true,
    'crumbMid' => [route('packages.index'), 'Packages'],
])

@php
    $bullets = $package->highlight_style === 'bullets';
    $hlItems = collect($highlights)->map(fn ($h, $i) => [
        'title' => $h['title'],
        'text' => $h['text'] ?: 'Ask us about this when you request your quote and we will tailor it to you.',
        'img' => $highlightImages[$i] ?? null,
    ])->all();
    $dayItems = collect($days)->map(fn ($d, $i) => [
        'title' => $d['title'] ?? 'Day '.($i + 1),
        'text' => $d['text'] ?? '',
        'img' => $dayImages[$i] ?? null,
        'points' => array_values(array_filter((array) ($d['points'] ?? []))),
    ])->all();
    $duration = $package->nights > 0 ? $package->nights.' nights' : '1 day';
    $facts = array_values(array_filter([
        ['icon' => 'calendar', 'label' => 'Duration', 'value' => $duration],
        $package->tourType ? ['icon' => 'compass', 'label' => 'Tour type', 'value' => $package->tourType->name] : null,
        $package->route ? ['icon' => 'map-pin', 'label' => 'Route', 'value' => $package->route] : null,
        $package->destination ? ['icon' => 'globe', 'label' => 'Destination', 'value' => $package->destination->name] : null,
    ]));
@endphp

{{-- Everything under the hero: 1390px wide (container-wide) and every corner square (the [&_*] rule zeroes the radius of all descendants) --}}
<div class="bg-white [&_*]:!rounded-none"><div class="container-wide py-8 lg:py-10">
        {{-- One centred reading column (about 1024px) for every section, each with the same top and bottom padding --}}
        <div class="mx-auto min-w-0 max-w-5xl">
            {{-- The package's short summary (Admin > Packages), which used to sit in the hero --}}
            @if(filled($package->summary))
                <section aria-labelledby="pd" class="py-8 lg:py-10">
                    <p class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber"></span>Description</p><h2 id="pd" class="text-heading">@heading('About this trip')</h2>
                    <div class="rich-lines mt-4 text-base leading-relaxed text-slate sm:text-lg">{{ \App\Support\Lines::html($package->summary) }}</div>
                </section>
            @endif

            @if($hlItems)
                <section aria-labelledby="hl" class="py-8 lg:py-10">
                    <p class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber"></span>Experiences</p><h2 id="hl" class="text-heading">@heading('Tour highlights')</h2>
                    @if($bullets)
                        {{-- Bullet list: only the item's own uploaded photo is shown, no automatic ones --}}
                        <ul class="pkg-bullets mt-6">
                            @foreach($highlights as $h)
                                <li>
                                    <span class="font-semibold text-ink">{{ $h['title'] }}</span>
                                    @if($h['text'])<div class="rich-lines mt-1 text-slate">{{ \App\Support\Lines::html($h['text'], true) }}</div>@endif
                                    @if($h['image'])<x-photo :base="$h['image']" :alt="$h['image_alt']" :widths="[480, 800, 1280]" sizes="(min-width:640px) 360px, 92vw" :ratio="[1600, 1200]" class="mt-3 aspect-[4/3] w-full max-w-sm" />@endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="mt-6">@include('partials.package-accordion', ['items' => $hlItems, 'kind' => 'highlight'])</div>
                    @endif
                </section>
            @endif

            @if($package->description || $facts)
                <section aria-labelledby="ov" class="py-8 lg:py-10">
                    <p class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber"></span>The trip</p><h2 id="ov" class="text-heading">@heading('Overview')</h2>
                    @if($package->description)<div class="prose-page mt-4 !max-w-none">{!! $package->description !!}</div>@endif
                    <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:flex lg:gap-3">
                        @foreach($facts as $f)
                            <li class="flex min-w-0 items-center gap-4 rounded-2xl border border-ink/10 bg-white p-4 lg:flex-auto lg:gap-3 lg:px-3">
                                <span class="grid size-12 shrink-0 place-items-center rounded-full bg-amber/25 text-amber-ink" aria-hidden="true">@icon($f['icon'], 'size-6')</span>
                                <div class="min-w-0"><span class="block text-xs font-semibold uppercase tracking-[0.18em] text-slate">{{ $f['label'] }}</span><span class="block font-display text-lg leading-snug text-ink">{{ $f['value'] }}</span></div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($dayItems)
                <section aria-labelledby="it" class="py-8 lg:py-10">
                    <p class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber"></span>Itinerary</p><h2 id="it" class="text-heading">@heading('Day by day')</h2>
                    <div class="mt-6">@include('partials.package-accordion', ['items' => $dayItems, 'kind' => 'day'])</div>
                </section>
            @endif

            @if($package->inclusions || $package->exclusions)
                <section class="grid gap-6 py-8 sm:grid-cols-2 lg:py-10">
                    @if($package->inclusions)
                        <div class="rounded-3xl border border-ink/10 bg-cream p-6">
                            <h2 class="font-display text-2xl">Included</h2>
                            <ul class="mt-4 space-y-3">@foreach($package->inclusions as $i)<li class="flex items-start gap-3"><span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-aqua text-ink">@icon('check', 'size-3.5')</span><span>{{ $i }}</span></li>@endforeach</ul>
                        </div>
                    @endif
                    @if($package->exclusions)
                        <div class="rounded-3xl bg-ink/5 p-6">
                            <h2 class="font-display text-2xl">@heading('Not included')</h2>
                            <ul class="mt-4 space-y-3">@foreach($package->exclusions as $i)<li class="flex items-start gap-3"><span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full bg-red-100 text-red-700">@icon('x', 'size-3.5')</span><span>{{ $i }}</span></li>@endforeach</ul>
                        </div>
                    @endif
                </section>
            @endif

            @if($package->images->isNotEmpty())
                <section aria-labelledby="gal" class="py-8 lg:py-10"><p class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber"></span>Gallery</p><h2 id="gal" class="text-heading">@heading('Gallery')</h2>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($package->images as $img)
                            <x-photo :base="$img->path" :alt="$img->alt" sizes="(min-width:1088px) 336px, (min-width:640px) 32vw, 46vw" class="aspect-[4/3] w-full rounded-2xl" />
                        @endforeach
                    </div>
                </section>
            @endif

            @if($package->faqs)
                <section aria-labelledby="pf" class="py-8 lg:py-10"><p class="mb-3 flex items-center gap-3 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber"></span>Good to know</p><h2 id="pf" class="text-heading">@heading('Questions about this trip')</h2>
                    <div class="mt-4 space-y-3">@foreach($package->faqs as $f)<x-faq-item :question="$f['question']">{{ $f['answer'] }}</x-faq-item>@endforeach</div>
                </section>
            @endif
        </div>

</div></div>

@if($related->isNotEmpty())
    <section class="bg-white pb-24 pt-32 [&_*]:!rounded-none"><div class="container-wide"><h2 class="text-heading">@heading('You might also like')</h2>
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach($related as $package)@include('partials.package-card', ['package' => $package])@endforeach</div>
    </div></section>
@endif

@php $bandType = $package->tourType?->name; @endphp
@include('partials.closing-band', ['label' => $bandType ?: 'Your Belgium trip', 'heading' => 'Ready for *'.($bandType ? $bandType.' in Belgium' : 'Belgium').'?*', 'modalType' => (string) $bandType])
@endsection
