{{-- One card on the Blog page: photo, a single plain text meta line (category · date · reading time), serif title, one-sentence excerpt and a "Read article" link.
     Square corners, no shadow, no badge. The title link is stretched over the whole card (one link per card). Include with: post. --}}
<article class="group relative flex flex-col">
    <div class="relative aspect-[3/2] overflow-hidden bg-sky-soft">
        @if($post->image)
            <x-photo :base="$post->image" :alt="$post->image_alt ?: ''" sizes="(min-width:1024px) 30vw, (min-width:640px) 45vw, 92vw" fetchpriority="low" :ratio="[1200, 800]" class="absolute inset-0 size-full transition-transform duration-700 group-hover:scale-105 motion-reduce:transition-none" />
        @endif
    </div>
    <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-ink/70">
        @if($post->category){{ $post->category }} <span aria-hidden="true">&middot;</span> @endif{{ ($post->published_at ?? $post->created_at)->format('M j, Y') }} <span aria-hidden="true">&middot;</span> {{ $post->read_minutes }} min read
    </p>
    <h2 class="mt-3 text-2xl leading-snug">
        <a href="{{ route('journal.show', $post->slug) }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $post->title }}</a>
    </h2>
    @if($post->excerpt)<p class="mt-2 line-clamp-3 text-[0.95rem] leading-relaxed text-ink/85">{{ $post->excerpt }}</p>@endif
    <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-amber-ink underline decoration-amber decoration-2 underline-offset-4 group-hover:text-ink" aria-hidden="true">Read article @icon('arrow-right', 'size-3.5')</span>
</article>
