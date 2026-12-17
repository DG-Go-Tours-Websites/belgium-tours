@extends('layouts.app')

@section('hero', '1')
@section('title', $post->title.' | The Journal | '.$site->brand)
@section('description', (string) ($post->excerpt ?? ''))
@if($post->is_placeholder)@section('noindex', '1')@endif

@push('schema')
    @if(! empty($post->faqs))
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org', '@type' => 'FAQPage',
            'mainEntity' => collect($post->faqs)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]])->all(),
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endif
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'BlogPosting',
        'headline' => $post->title,
        'description' => $post->excerpt,
        'image' => $post->image ? asset($post->image.'-1280.webp') : null,
        'datePublished' => ($post->published_at ?? $post->created_at)->toAtomString(),
        'dateModified' => $post->updated_at->toAtomString(),
        'mainEntityOfPage' => route('journal.show', $post->slug),
        'publisher' => ['@type' => 'Organization', 'name' => $site->brand],
    ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Journal', 'item' => route('journal.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => route('journal.show', $post->slug)],
        ],
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
{{-- One Journal article: header (tag, title, date and reading time), wide square photo, a readable text column, optional FAQs, quote band. NO rounded corners anywhere (the body's own images too). --}}
<article>
    {{-- Photo header like the Journal page: the article's own photo (else the Bruges canal), breadcrumb, category label, title, excerpt, date and reading time. Square, no quiz. --}}
    <header class="relative isolate -mt-[4.5rem] flex min-h-[26rem] flex-col justify-end overflow-hidden bg-ink text-white lg:-mt-[8rem] lg:min-h-[34rem]">
        <div class="absolute inset-0 z-0 overflow-hidden bg-ink" aria-hidden="true">
            @if($post->image)
                <x-photo :base="$post->image" :alt="$post->image_alt ?: ''" sizes="(max-width: 1023px) 110vw, 100vw" :eager="true" :ratio="[1600, 900]" class="absolute inset-0 size-full" />
            @else
                <x-photo base="images/photos/bruges-canal" alt="" sizes="(max-width: 1023px) 110vw, 100vw" :eager="true" class="absolute inset-0 size-full" />
            @endif
        </div>
        <div class="absolute inset-0 z-[1] bg-gradient-to-b from-ink/45 via-ink/35 to-ink/65" aria-hidden="true"></div>
        <div class="container-wide relative z-10 pb-12 pt-[calc(4.5rem+2.5rem)] lg:pb-16 lg:pt-[calc(8rem+2rem)]">
            <nav aria-label="Breadcrumb" class="text-sm font-semibold text-white [text-shadow:0_1px_8px_rgb(0_0_0/0.5)]"><a href="{{ route('home') }}" class="underline decoration-amber decoration-2 underline-offset-4">Home</a> / <a href="{{ route('journal.index') }}" class="underline decoration-amber decoration-2 underline-offset-4">Journal</a></nav>
            @if($post->category)
                <p class="mt-6 flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.22em] text-white [text-shadow:0_1px_8px_rgb(0_0_0/0.5)]"><span class="h-px w-10 bg-amber" aria-hidden="true"></span>{{ $post->category }}</p>
            @endif
            <h1 class="on-dark mt-4 max-w-4xl text-balance break-words font-serif text-[length:clamp(1.9rem,1.1rem+2.6vw,3.5rem)] font-medium leading-[1.12] !text-white [text-shadow:0_2px_4px_rgb(0_0_0/0.45),0_4px_24px_rgb(0_0_0/0.5)]">{{ $post->title }}</h1>
            <svg viewBox="0 0 300 14" preserveAspectRatio="none" class="mt-3 h-3 w-48 text-amber" fill="currentColor" aria-hidden="true"><path d="M1 6.5C70 3 190 1 299 1.4 193 4.6 78 10.6 1 13Z"/></svg>
            @if($post->excerpt)<p class="mt-6 max-w-2xl text-lg text-white [text-shadow:0_2px_4px_rgb(0_0_0/0.45),0_4px_24px_rgb(0_0_0/0.5)] sm:text-xl">{{ $post->excerpt }}</p>@endif
            <p class="mt-6 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold uppercase tracking-[0.16em] text-white [text-shadow:0_1px_8px_rgb(0_0_0/0.5)]">
                <time datetime="{{ ($post->published_at ?? $post->created_at)->toDateString() }}">{{ ($post->published_at ?? $post->created_at)->format('j F Y') }}</time>
                <span class="h-px w-8 bg-white/50" aria-hidden="true"></span>
                <span>{{ $post->read_minutes }} min read</span>
            </p>
        </div>
    </header>

    @if($post->is_placeholder)
        <div class="container-page max-w-5xl pt-8"><p class="border-l-4 border-amber bg-amber/20 px-5 py-3 text-sm text-ink">Sample article: placeholder text to be replaced with a real story before launch.</p></div>
    @endif

    <div class="container-page max-w-5xl py-12 sm:py-16">
        <div class="prose-page !max-w-none text-lg leading-relaxed [&_img]:!rounded-none [&_figure]:!rounded-none [&_blockquote]:!rounded-none [&_blockquote]:border-l-4 [&_blockquote]:border-amber [&_blockquote]:pl-5 [&_blockquote]:italic [&_h2]:mt-10 [&_h3]:mt-8">{!! $post->body !!}</div>

        <div class="mt-12 flex flex-wrap items-center gap-4 border-t border-ink/15 pt-8">
            <x-button square variant="cta" size="lg" icon="arrow-right" @click="$store.modal.open()">Get a Quote</x-button>
            <a href="{{ route('journal.index') }}" class="font-semibold underline decoration-amber decoration-2 underline-offset-4">All articles</a>
        </div>
    </div>


    @if(! empty($post->faqs))
        <section class="bg-ivory py-14 sm:py-20" aria-labelledby="post-faq-title">
            <div class="container-page max-w-5xl">
                <p class="flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.22em] text-slate"><span class="h-px w-10 bg-amber" aria-hidden="true"></span>FAQ</p>
                <h2 id="post-faq-title" class="mt-5 text-heading">@heading('Questions About *This Story*')</h2>
                <div class="mt-8 border-t border-ink/10">
                    @foreach($post->faqs as $f)
                        <details name="post-faq" @if($loop->first) open @endif class="group border-b border-ink/10 open:bg-amber/20">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-5 font-serif text-lg font-normal leading-snug text-ink sm:px-6 [&::-webkit-details-marker]:hidden">
                                <span>{{ $f['question'] }}</span>
                                @icon('chevron-down', 'size-5 shrink-0 text-amber-ink transition-transform group-open:rotate-180')
                            </summary>
                            <div class="px-4 pb-6 text-[0.95rem] leading-relaxed text-ink/85 sm:px-6">{!! \App\Support\Lines::html($f['answer']) !!}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</article>

@if($more->isNotEmpty())
    <section class="bg-cream py-14 sm:py-20" aria-labelledby="more-title">
        <div class="container-page">
            <h2 id="more-title" class="text-heading heading-amber">@heading('More *stories*')</h2>
            <div class="mt-10 grid gap-x-6 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($more as $p)
                    @include('partials.post-card', ['post' => $p])
                @endforeach
            </div>
        </div>
    </section>
@endif
@endsection
