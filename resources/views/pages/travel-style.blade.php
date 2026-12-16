@extends('layouts.app')

@section('title', $style->seo_title ?: $style->name.': a Belgium travel style | '.$site->brand)
@section('description', $style->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) ($style->intro ?: $style->description)), 155))
@section('hero', '1')
@php
    $w = \App\Support\PlaceContent::wording($style, 'style');
    $heroPhoto = $style->hero_image ?: $style->image;
@endphp
@if($heroPhoto)@section('og_image', asset($heroPhoto.'-1600.webp'))@endif

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Travel styles', 'item' => route('travel-styles.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $style->name, 'item' => route('travel-styles.show', $style->slug)],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('footer_flush', '1')

@section('content')
@include('partials.quiz-hero', [
    'heroTitle' => $style->hero_title ?: $style->name,
    'heroOneLine' => true,
    'heroOneLineEverywhere' => true,
    'heroAccents' => true,
    'heroText' => $style->hero_text ?: $style->description,
    'heroImage' => $heroPhoto,
    'heroAlt' => ($style->hero_image ? $style->hero_image_alt : $style->image_alt) ?: $style->name,
    'heroButton' => [$style->hero_button_label, $style->hero_button_link],
    'crumbMid' => [route('travel-styles.index'), 'Travel styles'],
    'crumb' => $style->name,
])

@include('partials.place-intro', ['place' => $style, 'heading' => $w['intro_heading']])
@include('partials.place-gallery', ['heading' => $w['gallery_heading'], 'photos' => $style->gallery])

{{-- TRIPS OF THIS STYLE --}}
<section class="bg-ivory py-16 sm:py-24" aria-labelledby="style-trips-title">
    <div class="container-wide">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-section-heading id="style-trips-title" :title="$w['trips_heading']" :sub="$w['trips_text']" />
            <x-button square :href="route('packages.index')" variant="outline" icon="arrow-right" class="hover:!border-cta-hover hover:!bg-cta-hover hover:!text-white">{{ $w['trips_button_label'] }}</x-button>
        </div>
        @if($packages->isEmpty())
            <p class="mt-10 bg-paper p-6 shadow-card">@if(filled($style->trips_empty_text)){{ $style->trips_empty_text }} <button type="button" class="font-semibold underline" @click="$store.modal.open()">Tell us what you have in mind</button>@else We are adding {{ \Illuminate\Support\Str::lower($style->name) }} trips. In the meantime <button type="button" class="font-semibold underline" @click="$store.modal.open()">tell us what you have in mind</button> and we will plan one for you.@endif</p>
        @else
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($packages as $package)@include('partials.package-card', ['package' => $package, 'level' => 3])@endforeach
            </div>
        @endif
    </div>
</section>

{{-- OTHER TRAVEL STYLES --}}
@if($others->isNotEmpty())
<section class="bg-white py-16 sm:py-24" aria-labelledby="style-more-title">
    <div class="container-wide">
        <h2 id="style-more-title" class="text-heading">@heading($w['others_heading'])</h2>
        <div class="mt-10">
            @include('partials.place-tiles', ['label' => 'Other travel styles', 'items' => $others->map(fn ($o) => ['name' => $o->name, 'url' => route('travel-styles.show', $o->slug), 'image' => $o->image, 'focus' => $o->image_focus, 'sub' => $o->packages_count === 1 ? '1 tour' : $o->packages_count.' tours'])->all()])
        </div>
    </div>
</section>
@endif

@include('partials.closing-band', ['label' => $w['cta_label'], 'heading' => $w['cta_heading'], 'text' => $w['cta_text'], 'modalType' => ''])
@endsection
