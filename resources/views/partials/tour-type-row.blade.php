{{-- The row of tour type photo cards: ONE source for the home "Every Way to Travel Belgium" section and the /tours page.
     Phones: a swipeable scroll-snap carousel (the next card peeks in from the right) with dots; from md up: 2 columns, from xl a single row of 4.
     Include with: types (a collection of TourType); optional discover = true (the cards say "Discover {name}" and link to the page). The card itself is partials/tour-type-card. --}}
    <div class="mt-12" x-data="pageCarousel()">
    <div x-ref="track" @scroll.passive="update()" tabindex="0" aria-label="Ways to travel, swipe to see more" class="relative flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pr-8 [scrollbar-width:none] motion-reduce:scroll-auto md:grid md:snap-none md:grid-cols-2 xl:grid-cols-4 md:gap-5 md:overflow-visible md:pr-0 [&::-webkit-scrollbar]:hidden">
        @foreach($types as $t)
            @include('partials.tour-type-card', ['t' => $t, 'discover' => $discover ?? false, 'cls' => 'w-[calc(100vw-2rem)] shrink-0 snap-start md:w-auto md:shrink'])
        @endforeach
    </div>
    {{-- Pagination dots (same pills as the package carousels), phones only --}}
    <div x-show="pages > 1" x-cloak class="mt-6 md:hidden">
        <div class="flex items-center justify-center gap-4">
            <button type="button" @click="prev()" :disabled="page === 0" aria-label="Previous card" class="grid size-11 place-items-center rounded-full border-2 border-ink/25 text-ink transition hover:border-ink hover:bg-ink hover:text-cream disabled:pointer-events-none disabled:opacity-30">@icon('arrow-right', 'size-5 rotate-180')</button>
            <div class="flex items-center gap-0" role="group" aria-label="Choose a card">
                <template x-for="p in pages" :key="p">
                    <button type="button" @click="go(p - 1)" :aria-label="'Card ' + p" :aria-current="page === p - 1 ? 'true' : null" class="group grid h-6 place-items-center" :class="page === p - 1 ? 'w-14' : 'w-6'"><span class="block h-2 rounded-full transition-all duration-300" :class="page === p - 1 ? 'w-12 bg-amber' : 'w-2.5 bg-ink/20 group-hover:bg-ink/40'"></span></button>
                </template>
            </div>
            <button type="button" @click="next()" :disabled="page >= pages - 1" aria-label="Next card" class="grid size-11 place-items-center rounded-full border-2 border-ink/25 text-ink transition hover:border-ink hover:bg-ink hover:text-cream disabled:pointer-events-none disabled:opacity-30">@icon('arrow-right', 'size-5')</button>
        </div>
        <p class="mt-2 text-center text-xs font-semibold uppercase tracking-[0.2em] text-slate" aria-live="polite"><span x-text="page + 1"></span> / <span x-text="pages"></span></p>
    </div>
    </div>
