@extends('layouts.app')

@section('title', $page->seo_title ?: $page->title)
@section('description', (string) ($page->meta_description ?? ''))
@section('hero', '1')
@if($page->noindex)@section('noindex', '1')@endif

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

<section class="py-12 sm:py-16">
    <div class="container-page">
        <div class="prose-page">{!! $page->body !!}</div>
    </div>
</section>

{{-- The same sections as on the home page, with the home page wording --}}
@include('partials.tailor-made')

@include('partials.travel-your-way', [
    'tourTypes' => $tourTypes,
    'eyebrow' => $c('way_eyebrow') ?: 'Pick your pace',
    'heading' => $c('way_heading') ?: 'Travel *Your Way*',
])

@include('partials.why-choose-us')

@include('partials.testimonials')

@include('partials.blog-section')
@endsection
