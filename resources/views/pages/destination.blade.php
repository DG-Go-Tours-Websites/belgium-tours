@extends('layouts.app')

@section('title', $destination->seo_title ?: $destination->name.' Tours and Trips | '.$site->brand)
@section('description', $destination->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($destination->intro ?: $destination->description)), 155))
@section('hero', '1')
@php
    $w = \App\Support\PlaceContent::wording($destination, 'destination');
    $heroPhoto = $destination->hero_image ?: $destination->image;
@endphp
@if($heroPhoto)@section('og_image', asset($heroPhoto.'-1600.webp'))@endif

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Destinations', 'item' => route('destinations.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $destination->name, 'item' => route('destinations.show', $destination->slug)],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('footer_flush', '1')

@section('content')
@include('partials.quiz-hero', [
    'heroTitle' => $destination->hero_title ?: 'Explore '.$destination->name,
    'heroOneLine' => true,
    'heroOneLineEverywhere' => true,
    'heroAccents' => true,
    'heroText' => $destination->hero_text ?: $destination->description,
    'heroImage' => $heroPhoto,
    'heroAlt' => ($destination->hero_image ? $destination->hero_image_alt : $destination->image_alt) ?: $destination->name,
    'heroButton' => [$destination->hero_button_label, $destination->hero_button_link],
    'crumbMid' => [route('destinations.index'), 'Destinations'],
    'crumb' => $destination->name,
])

@include('partials.place-intro', ['place' => $destination, 'heading' => $w['intro_heading']])
@include('partials.place-gallery', ['heading' => $w['gallery_heading'], 'photos' => $destination->gallery])

{{-- TRIPS THAT VISIT IT --}}
<section class="bg-ivory py-16 sm:py-24" aria-labelledby="dest-trips-title">
    <div class="container-wide">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-section-heading id="dest-trips-title" :title="$w['trips_heading']" :sub="$w['trips_text']" />
            <x-button square :href="route('packages.index', ['experience' => $destination->slug])" variant="outline" icon="arrow-right" class="hover:!border-cta-hover hover:!bg-cta-hover hover:!text-white">{{ $w['trips_button_label'] }}</x-button>
        </div>
        @if($packages->isEmpty())
            <p class="mt-10 bg-paper p-6 shadow-card">@if(filled($destination->trips_empty_text)){{ $destination->trips_empty_text }} <button type="button" class="font-semibold underline" @click="$store.modal.open()">Tell us what you have in mind</button>@else We are adding trips that visit {{ $destination->name }}. In the meantime <button type="button" class="font-semibold underline" @click="$store.modal.open()">tell us what you have in mind</button> and we will plan one for you.@endif</p>
        @else
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $package)@include('partials.package-card', ['package' => $package, 'level' => 3])@endforeach
            </div>
        @endif
    </div>
</section>

{{-- OTHER DESTINATIONS --}}
@if($others->isNotEmpty())
<section class="bg-white py-16 sm:py-24" aria-labelledby="dest-more-title">
    <div class="container-wide">
        <h2 id="dest-more-title" class="text-heading">@heading($w['others_heading'])</h2>
        <div class="mt-10">
            @include('partials.place-tiles', ['label' => 'Other destinations', 'items' => $others->map(fn ($o) => ['name' => $o->name, 'url' => route('destinations.show', $o->slug), 'image' => $o->image, 'focus' => $o->image_focus, 'sub' => $o->packages_count === 1 ? '1 tour' : $o->packages_count.' tours'])->all()])
        </div>
    </div>
</section>
@endif

@include('partials.closing-band', ['label' => $w['cta_label'], 'heading' => $w['cta_heading'], 'text' => $w['cta_text'], 'modalType' => ''])
@endsection