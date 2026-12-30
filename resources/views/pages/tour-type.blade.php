@extends('layouts.app')

@section('title', $type->seo_title ?: $type->name.' tours of Belgium | '.$site->brand)
@section('description', $type->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($type->intro ?: $type->summary)), 155))
@section('hero', '1')
@section('footer_flush', '1') {{-- the last section is a full-width photo band, so the footer sits right under it --}}
@php
    $w = \App\Support\PlaceContent::wording($type, 'tour');
    $heroPhoto = $type->hero_image ?: $type->image;
@endphp
@if($heroPhoto)@section('og_image', asset($heroPhoto.'-1600.webp'))@endif

@push('preload')
    @if($heroPhoto)
        <link rel="preload" as="image" href="{{ asset($heroPhoto.'-800.webp') }}" imagesrcset="{{ asset($heroPhoto.'-480.webp') }} 480w, {{ asset($heroPhoto.'-800.webp') }} 800w, {{ asset($heroPhoto.'-1280.webp') }} 1280w" imagesizes="100vw" fetchpriority="high">
    @endif
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tour Types', 'item' => route('tours.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $type->name, 'item' => route('tours.show', $type->slug)],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
{{-- HERO: headline and short description on the left, the quiz on the right --}}
@include('partials.quiz-hero', [
    'heroTitle' => $type->headline ?: $type->name,
    'heroText' => $type->intro ?: $type->summary,
    'heroAccents' => true,
    'heroOneLine' => $type->slug === 'rail-tours', // "Belgium by Train" stays on one line at every width
    'heroOneLineEverywhere' => $type->slug === 'rail-tours',
    'heroImage' => $heroPhoto,
    'heroAlt' => ($type->hero_image ? $type->hero_image_alt : $type->image_alt) ?: $type->name,
    'heroButton' => [$type->hero_button_label, $type->hero_button_link],
    'crumbMid' => [route('tours.index'), 'Tour Types'],
    'crumb' => $type->name,
])

@include('partials.place-intro', ['place' => $type, 'heading' => $w['intro_heading'], 'body' => (string) $type->intro_body])
@include('partials.place-gallery', ['heading' => $w['gallery_heading'], 'photos' => $type->gallery])

{{-- TRIPS OF THIS TYPE --}}
<section class="py-16 sm:py-20" aria-labelledby="trips-title">
    <div class="container-wide"> {{-- boxed at 1390px --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-section-heading id="trips-title" :title="$w['trips_heading']" :sub="$w['trips_text']" />
            <x-button square :href="route('packages.index', ['type' => $type->slug])" variant="outline" icon="arrow-right" class="hover:!border-cta-hover hover:!bg-cta-hover hover:!text-white">{{ $w['trips_button_label'] }}</x-button>
        </div>
        @if($packages->isEmpty())
            <p class="mt-10 rounded-2xl bg-paper p-6 shadow-card">@if(filled($type->trips_empty_text)){{ $type->trips_empty_text }} <button type="button" class="font-semibold underline" @click="$store.modal.open({ tourType: @js($type->name) })">Tell us what you have in mind</button>@else We are adding {{ strtolower($type->name) }} trips. In the meantime <button type="button" class="font-semibold underline" @click="$store.modal.open({ tourType: @js($type->name) })">tell us what you have in mind</button> and we will plan one for you.@endif</p>
        @else
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $package)@include('partials.package-card', ['package' => $package, 'level' => 3])@endforeach
            </div>
        @endif
    </div>
</section>

{{-- OTHER WAYS TO TRAVEL --}}
@if($others->isNotEmpty())
<section class="bg-white py-16 sm:py-24" aria-labelledby="others-title">
    <div class="container-wide">
        <h2 id="others-title" class="text-heading">@heading($w['others_heading'])</h2>
        {{-- Photo cards like the home "Three Ways to Travel" cards (shared partial): two across from sm up, stacked on phones --}}
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($others as $o)
                @include('partials.tour-type-card', ['t' => $o, 'discover' => true])
            @endforeach
        </div>
    </div></section>
@endif

{{-- FINAL CTA: the shared closing band --}}
@include('partials.closing-band', ['label' => $w['cta_label'], 'heading' => $w['cta_heading'], 'text' => $w['cta_text'], 'modalType' => $type->name])
@endsection
