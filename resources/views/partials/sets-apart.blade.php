{{-- "What Sets Us Apart" (About Us): heading and a 2x2 list of icon points on the left, photo on the right from lg up (photo first on smaller screens), on white (the layout of
     partials/why-choose-us). Wording: Admin > Pages > About; defaults in App\Support\AboutApart. The label and intro text show only when filled. Include with: page. --}}
<section class="bg-white py-16 sm:py-24" aria-labelledby="apart-title">
    <div class="container-page grid gap-10 lg:grid-cols-2 lg:items-center lg:gap-16">
        <div class="relative h-[26rem] overflow-hidden shadow-card sm:h-[32rem] lg:order-last lg:h-[36rem]">
            <x-photo base="images/photos/sets-apart-bruges-boat" alt="A sightseeing boat full of visitors on a Bruges canal between red-brick buildings and autumn trees" :ratio="[1, 1]" :widths="[480, 800, 1280, 1600]" sizes="(min-width:1024px) 600px, 92vw" fetchpriority="low" class="absolute inset-0 size-full" />
        </div>

        <div>
            @if($page->block('apart_eyebrow'))
                <p class="mb-5 flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.22em] text-slate">
                    <span class="h-px w-10 bg-amber" aria-hidden="true"></span>{{ $page->block('apart_eyebrow') }}
                </p>
            @endif
            <h2 id="apart-title" class="font-serif text-heading">@heading($page->block('apart_heading', \App\Support\AboutApart::DEFAULTS['apart_heading']))</h2>
            @if($page->block('apart_sub'))<p class="mt-6 max-w-lg text-lg leading-relaxed text-slate">{{ $page->block('apart_sub') }}</p>@endif

            <ul class="mt-8 grid gap-x-8 gap-y-7 sm:grid-cols-2">
                @foreach(\App\Support\AboutApart::ICONS as $n => $icon)
                    <li class="flex gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sky text-teal-deep ring-1 ring-teal-deep/25" aria-hidden="true">@icon($icon, 'size-5')</span>
                        <div>
                            <h3 class="font-serif text-xl font-normal leading-snug">{{ $page->block("apart_{$n}_title", \App\Support\AboutApart::DEFAULTS["apart_{$n}_title"]) }}</h3>
                            <p class="mt-1 text-[0.95rem] leading-relaxed text-slate">{{ $page->block("apart_{$n}_text", \App\Support\AboutApart::DEFAULTS["apart_{$n}_text"]) }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
