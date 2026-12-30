@extends('layouts.app')

@section('title', $page->seo_title ?: 'Tour Types: ways to travel Belgium | '.$site->brand)
@section('description', $page->meta_description ?: 'Self drive, chauffeur driven and coach tours of Belgium: pick the way you want to travel and see the trips built for it.')
@if($page->noindex)@section('noindex', '1')@endif
@section('hero', '1')
@section('footer_flush', '1')

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tour Types', 'item' => route('tours.index')],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@php $d = \App\Support\PlaceContent::OVERVIEW['tours']; @endphp
@include('partials.quiz-hero', [
    'heroTitle' => $page->block('hero_headline', $d['hero_headline']),
    'heroText' => $page->block('hero_sub', $d['hero_sub']),
    'heroImage' => $page->block('hero_image', $d['hero_image']),
    'heroAlt' => $page->block('hero_image_alt', $d['hero_image_alt']),
    'heroButton' => [$page->block('hero_button_label'), $page->block('hero_button_link')],
    'heroAccents' => true,
    'crumb' => 'Tour Types',
])

{{-- Headline, then the same tour type cards as the home page --}}
<section class="bg-white py-[90px]" aria-labelledby="all-types-title">
    <div class="container-wide">
        {{-- Headline: Admin > Pages > Tour Types --}}
        <h2 id="all-types-title" class="text-center font-serif text-heading">@heading($page->block('cards_heading', 'Choose Your Way to *Travel*'))</h2>

        @if($types->isEmpty())
            <p class="mt-10 bg-paper p-6 shadow-card">Tour types are coming soon. <a href="{{ route('packages.index') }}" class="font-semibold underline">Browse all packages</a> in the meantime.</p>
        @endif
    </div>
    {{-- The same row of cards as the home "Every Way to Travel Belgium" section (partials/tour-type-row, partials/tour-type-card) --}}
    @unless($types->isEmpty())
        @include('partials.tour-type-row', ['types' => $types, 'discover' => true])
    @endunless
</section>

@include('partials.closing-band', ['label' => $page->block('cta_label', $d['cta_label']), 'heading' => $page->block('cta_heading', $d['cta_heading']), 'text' => $page->block('cta_text', \App\Support\PlaceContent::CTA_TEXT), 'modalType' => ''])
@endsection
