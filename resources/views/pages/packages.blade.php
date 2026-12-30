@extends('layouts.app')

@section('title', 'Belgium Tour Packages | '.$site->brand)
@section('description', 'Browse self drive, chauffeur driven and coach tour packages in Belgium. Every trip can be tailored. Request a free quote.')
@if($activeType || $activeDestination || $activeExperience || $activePlace)@section('canonical', route('packages.index'))@endif
@section('footer_flush', '1') {{-- the FAQ band is the last section, so the footer sits right under it --}}

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Packages', 'item' => route('packages.index')],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @if($faqs->isNotEmpty())
        <script type="application/ld+json">{!! json_encode([
            "\x40context" => 'https://schema.org', '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => [
                '@type' => 'Question', 'name' => $f->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->answer],
            ])->values(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('hero', '1')

@section('content')
{{-- Photo hero with the main quiz form, the same as the other pages. Its headline is this page's one h1. --}}
@include('partials.quiz-hero', [
    'heroTitle' => 'Belgium Trip *Packages*',
    'heroText' => 'Sample trips to start from. Every one can be changed to suit your dates, pace and budget.',
    'heroImage' => 'images/photos/packages-hero-het-steen',
    'heroAlt' => 'The medieval stone castle Het Steen beside a bridge in Antwerp under a blue sky',
    'crumb' => 'Packages',
])

<section class="py-12 sm:py-16">
    <div class="container-page">
        <form method="GET" action="{{ route('packages.index') }}" class="flex flex-wrap items-end gap-3" aria-label="Filter packages">
            <div>
                <label for="flt-type" class="mb-1 block text-sm font-semibold">Tour type</label>
                <select id="flt-type" name="type" class="min-h-11 rounded-xl border-2 border-slate/30 bg-white px-3 focus:border-ink focus:outline-none">
                    <option value="">All tour types</option>
                    @foreach($tourTypes as $t)<option value="{{ $t->slug }}" @selected($activeType === $t->slug)>{{ $t->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="flt-dest" class="mb-1 block text-sm font-semibold">Region</label>
                <select id="flt-dest" name="destination" class="min-h-11 rounded-xl border-2 border-slate/30 bg-white px-3 focus:border-ink focus:outline-none">
                    <option value="">All regions</option>
                    @foreach($destinations as $d)<option value="{{ $d->slug }}" @selected($activeDestination === $d->slug)>{{ $d->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="flt-exp" class="mb-1 block text-sm font-semibold">Destination</label>
                <select id="flt-exp" name="experience" class="min-h-11 rounded-xl border-2 border-slate/30 bg-white px-3 focus:border-ink focus:outline-none">
                    <option value="">All destinations</option>
                    @foreach($experiences as $e)<option value="{{ $e->slug }}" @selected($activeExperience === $e->slug)>{{ $e->name }}</option>@endforeach
                </select>
            </div>
            <x-button type="submit" variant="dark">Filter</x-button>
            @if($activeType || $activeDestination || $activeExperience)<a href="{{ route('packages.index') }}" class="min-h-11 py-3 font-semibold underline">Clear</a>@endif
        </form>

        @if($activePlace)
            <p class="mt-4 text-slate">Showing trips that visit <strong class="text-ink">{{ $activePlace }}</strong>. <a href="{{ route('packages.index') }}" class="font-semibold underline">Show all packages</a></p>
        @endif

        @if($packages->isEmpty())
            <p class="mt-10 rounded-2xl bg-paper p-6 shadow-card">No packages match those filters yet. <a href="{{ route('packages.index') }}" class="font-semibold underline">Show all packages</a> or <button type="button" class="font-semibold underline" @click="$store.modal.open()">ask us to plan one for you</button>.</p>
        @else
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $package)@include('partials.package-card', ['package' => $package, 'level' => 2])@endforeach
            </div>
        @endif
    </div>
</section>

{{-- Bands under the package cards, in this order (shared partials, the same ones as on the home page): stress-free travel, simple secure payments, testimonials, then the FAQs --}}
@include('partials.page-stress-free')
@include('partials.page-payments')
@include('partials.page-testimonials')
@include('partials.faq-band', ['faqs' => $faqs, 'heading' => 'Frequently Asked *Questions*', 'titleId' => 'pkg-faq-title', 'name' => 'faq-packages', 'eyebrow' => null])
@endsection
