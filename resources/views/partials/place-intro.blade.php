{{-- The intro section under the hero of a destination or travel style page: photo left, text right (stacked on phones).
     Include with: place (Experience or TravelStyle), heading (*accent* markers allowed). Text and photo are edited in the admin. --}}
@if(filled($place->intro))
<section class="bg-white py-16 sm:py-24" aria-labelledby="place-intro-title">
    <div class="container-wide grid items-center gap-8 {{ $place->intro_image ? 'lg:grid-cols-2 lg:gap-14' : '' }}">
        @if($place->intro_image)
            <x-photo :base="$place->intro_image" :alt="$place->intro_image_alt ?: $place->name" sizes="(min-width: 1024px) 680px, 100vw" class="aspect-[4/3] w-full object-cover" />
        @endif
        <div class="max-w-2xl">
            <h2 id="place-intro-title" class="text-heading">@heading($heading)</h2>
            @foreach(preg_split('/\R\s*\R/', trim($place->intro)) as $paragraph)
                <p class="mt-5 whitespace-pre-line text-lg leading-relaxed text-slate">{{ trim($paragraph) }}</p>
            @endforeach
        </div>
    </div>
</section>
@endif
