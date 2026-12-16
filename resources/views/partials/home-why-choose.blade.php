{{-- "Why Choose Us": shared by the home page and About Us, so both always match. Wording: Admin > Pages > Home (wcu_*). Include with: c (content closure). --}}
@php
    $wcu = collect([1, 2, 3, 4])->map(fn ($n) => ['icon' => ['svg:local-expertise', 'svg:tailor-made', 'svg:handpicked-stays', 'shield'][$n - 1], 'title' => $c("wcu_{$n}_title"), 'text' => $c("wcu_{$n}_text")])->filter(fn ($f) => $f['title']);
@endphp
@if($wcu->isNotEmpty())
<section x-ignore data-lazy-alpine class="cv-auto relative isolate overflow-hidden bg-mist py-16 text-ink sm:py-24" aria-labelledby="ht-wcu">
    {{-- Decorative Antwerp skyline (client-supplied image turned into a soft tint), bottom right, behind everything; hidden on phones --}}
    <img src="{{ asset('images/decor/antwerp-skyline.webp') }}" alt="" aria-hidden="true" width="927" height="617" loading="lazy" class="pointer-events-none absolute bottom-0 right-0 -z-10 hidden h-[24rem] w-auto max-w-[60%] select-none opacity-60 md:block lg:h-[28rem]">
    <div class="container-wide">
        <div class="flex flex-wrap items-end justify-between gap-6 max-md:justify-center max-md:text-center">
            <div class="max-w-2xl">
                @include('partials.ht-eyebrow', ['label' => $c('wcu_eyebrow') ?: 'Why choose us', 'mobileCenter' => true])
                <h2 id="ht-wcu" class="mt-5 font-serif text-heading">@heading($c('wcu_heading') ?: 'Why Choose *Us*')</h2>
                @if($c('wcu_sub'))<p class="mt-4 text-lg text-ink/85">{{ $c('wcu_sub') }}</p>@endif
            </div>
            <x-button square variant="cta" size="lg" icon="arrow-right" @click="$store.modal.open()">Get a Quote</x-button>
        </div>
        <div class="mt-12 grid gap-6 lg:grid-cols-[1fr_1.1fr]">
            <div class="relative min-h-[20rem] overflow-hidden">
                @php [$wcuImage, $wcuAlt] = \App\Support\HomeContent::image('wcu_image'); @endphp
                <x-photo :base="$wcuImage" :alt="$wcuAlt" :widths="[480, 800, 1280]" sizes="(min-width:1024px) 45vw, 92vw" fetchpriority="low" :ratio="[1600, 1044]" class="absolute inset-0 size-full" />
            </div>
            {{-- Phones: a swipeable scroll-snap carousel (one card at a time, the next card peeks 20px in from the right) with pill dots like the package carousels; from sm up the 2x2 grid is unchanged --}}
            <div class="min-w-0" x-data="pageCarousel()">
                <div x-ref="track" @scroll.passive="update()" tabindex="0" aria-label="Why travel with us, swipe to see more"
                     class="relative grid gap-4 sm:grid-cols-2 max-sm:flex max-sm:snap-x max-sm:snap-mandatory max-sm:gap-3 max-sm:overflow-x-auto max-sm:scroll-smooth max-sm:pb-1 max-sm:[scrollbar-width:none] max-sm:after:w-5 max-sm:after:shrink-0 max-sm:after:content-[''] max-sm:motion-reduce:scroll-auto max-sm:[&::-webkit-scrollbar]:hidden">
                    @foreach($wcu as $f)
                        <div class="border border-mist-deep bg-white p-6 shadow-[0_8px_22px_-14px_var(--color-mist-deep)] max-sm:w-[calc(100%-2rem)] max-sm:shrink-0 max-sm:snap-start">
                            <span class="grid size-12 place-items-center rounded-full bg-mint text-teal-deep">@if(str_starts_with($f['icon'], 'svg:'))<span class="qicon size-7" style="--qi: url({{ asset('images/why-icons/'.substr($f['icon'], 4).'.svg') }})" aria-hidden="true"></span>@else @icon($f['icon'], 'size-6')@endif</span>
                            <h3 class="mt-4 font-display text-xl text-ink">{{ $f['title'] }}</h3>
                            <p class="mt-2 text-[0.95rem] text-ink/80">{{ $f['text'] }}</p>
                        </div>
                    @endforeach
                </div>
                <div x-show="pages > 1" x-cloak class="mt-5 flex items-center justify-center gap-0 sm:hidden" role="group" aria-label="Choose a card">
                    <template x-for="p in pages" :key="p">
                        <button type="button" @click="go(p - 1)" :aria-label="'Card ' + p" :aria-current="page === p - 1 ? 'true' : null" class="group grid h-6 place-items-center" :class="page === p - 1 ? 'w-14' : 'w-6'"><span class="block h-2 rounded-full transition-all duration-300" :class="page === p - 1 ? 'w-12 bg-amber' : 'w-2.5 bg-ink/20 group-hover:bg-ink/40'"></span></button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
