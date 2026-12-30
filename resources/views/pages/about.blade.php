@extends('layouts.app')

@section('title', $page->seo_title ?: $page->title)
@section('description', (string) ($page->meta_description ?? ''))
@section('hero', '1')
@if($page->noindex)@section('noindex', '1')@endif

@push('schema')
    <script type="application/ld+json">{!! json_encode([
        "\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'About Us', 'item' => route('about')],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
@include('partials.quiz-hero', [
    'heroTitle' => $page->block('hero_headline', 'About *Us*'),
    'heroText' => $page->block('hero_sub', 'How we plan self drive, chauffeur driven and coach tours of Belgium.'),
    'heroImage' => $page->block('hero_image', \App\Support\InfoPages::BANNERS['about'][0]),
    'heroAlt' => $page->block('hero_image_alt', \App\Support\InfoPages::BANNERS['about'][1]),
    'crumb' => 'About Us',
    'heroOneLine' => true,
])

@php $c = fn ($k) => $home->block($k); @endphp

{{-- Tailor-made has its own About wording and photos; the sections after it repeat the home page, with the home page wording --}}
@include('partials.tailor-made', ['square' => true, 'about' => true])

@include('partials.sets-apart')

@include('partials.home-why-choose')

@include('partials.page-testimonials')

@include('partials.blog-section')
@endsection
