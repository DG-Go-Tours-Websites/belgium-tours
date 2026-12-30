@extends('layouts.app')

@section('footer_flush', '1')
@section('hero', '1')
@section('title', 'Belgium Travel Journal: Stories and Tips | '.$site->brand)
@section('description', 'Stories and travel notes from Belgium: Bruges, Ghent, Brussels, the Ardennes and the slow way to see them.')
@if(! $indexable)@section('noindex', '1')@endif

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Journal', 'item' => route('journal.index')],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
{{-- The blog page, laid out like a travel journal index: a photo header (breadcrumb, small label, title, one intro line; no quiz, no button), then every
     published article in a plain card grid (no featured post, no filters, no pagination), then the footer. Square corners everywhere. --}}
<section class="relative isolate -mt-[4.5rem] flex min-h-[26rem] flex-col justify-end overflow-hidden bg-ink text-white lg:-mt-[8rem] lg:min-h-[32rem]" aria-label="Journal header">
    <div class="absolute inset-0 z-0 overflow-hidden bg-ink" aria-hidden="true">
        <x-photo base="images/photos/journal-hero-ardennes" alt="" sizes="(max-width: 1023px) 110vw, 100vw" :eager="true" :ratio="[1600, 900]" class="absolute inset-0 size-full" />
    </div>
    <div class="absolute inset-0 z-[1] bg-gradient-to-b from-ink/45 via-ink/35 to-ink/60" aria-hidden="true"></div>
    <div class="container-wide relative z-10 pb-12 pt-[calc(4.5rem+2.5rem)] lg:pb-16 lg:pt-[calc(8rem+2rem)]">
        <nav aria-label="Breadcrumb" class="text-sm font-semibold text-white [text-shadow:0_1px_8px_rgb(0_0_0/0.5)]"><a href="{{ route('home') }}" class="underline decoration-amber decoration-2 underline-offset-4">Home</a> / Journal</nav>
        <p class="mt-6 flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.22em] text-white [text-shadow:0_1px_8px_rgb(0_0_0/0.5)]"><span class="h-px w-10 bg-amber" aria-hidden="true"></span>Stories and tips</p>
        @include('partials.hero-headline', ['title' => 'Belgium Travel Journal'])
        <p class="mt-5 max-w-xl text-lg text-white [text-shadow:0_2px_4px_rgb(0_0_0/0.45),0_4px_24px_rgb(0_0_0/0.5)] sm:text-xl">Travel notes, local tips and ideas for planning your trip to Belgium.</p>
    </div>
</section>

<section class="bg-white py-14 sm:py-20" aria-label="Articles">
    <div class="container-wide">
        @if($posts->isEmpty())
            <p class="text-lg text-slate">No articles yet. Please check back soon.</p>
        @else
            <div class="grid gap-x-8 gap-y-14 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($posts as $post)
                    @include('partials.post-list-card', ['post' => $post])
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
