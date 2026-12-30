{{-- Header for the "Homepage Test" design: a slim contact strip above the main bar, transparent over the hero and solid once scrolled.
     Same Go Belgium logo as the real site (white version while transparent, see app.css). --}}
@php
    $navTypes = \App\Models\TourType::active()->with(['packages' => fn ($q) => $q->published()->orderByDesc('is_featured')->orderBy('sort')])->get();
    $aboutItems = [
        // label, link, photo, blurb, crop focus (CSS object-position: the photos are 16:9, the cards 4:3 or square)
        ['About Us', route('about'), 'images/photos/about-menu-village', 'Who we are and how we plan your Belgium trip.', '30% 50%'],
        ['Meet Our Team', route('team'), 'images/photos/about-menu-fens', 'The people who plan and look after your journey.', '25% 50%'],
        ['Testimonials', route('testimonials'), 'images/photos/about-menu-namur', 'Read what other travelers say about their trips.', '45% 50%'],
        ['FAQs', route('faqs'), 'images/photos/about-menu-marsh', 'Quick answers to the questions we hear most.', '65% 50%'],
    ];
    // Each card shows the SAME photo as the hero of its own page (Admin > Pages > banner photo; the starter banner when none is saved there). The crop focus above was tuned for the starter photos, so a replaced photo is centered.
    $aboutHeroPages = \App\Models\Page::whereIn('slug', ['about', 'team', 'testimonials', 'faqs'])->get()->keyBy('slug');
    foreach (['about', 'team', 'testimonials', 'faqs'] as $i => $aboutSlug) {
        $starter = \App\Support\InfoPages::BANNERS[$aboutSlug][0];
        $heroPhoto = ($aboutHeroPages[$aboutSlug] ?? null)?->block('hero_image', $starter) ?: $starter;
        $aboutItems[$i][2] = $heroPhoto;
        if ($heroPhoto !== $starter) { $aboutItems[$i][4] = '50% 50%'; }
    }
    $aboutLinks = array_map(fn ($i) => [$i[0], $i[1]], $aboutItems);
    // The Destinations and Travel Styles menus: every active destination / travel style, each with its published trip count.
    $navDestinations = \App\Models\Experience::active()->withCount(['packages' => fn ($q) => $q->where('is_published', true)])->get();
    $navStyles = \App\Models\TravelStyle::active()->withCount(['packages' => fn ($q) => $q->where('is_published', true)])->get();
    $link = 'nav-link relative inline-flex min-h-11 items-center gap-1 whitespace-nowrap px-2 text-[0.9rem] font-medium min-[1150px]:px-3.5 min-[1150px]:text-base xl:px-4 2xl:px-5 text-ink hover:text-ink/70';
    // Tour Types, Destinations, Travel Styles and About Us are LINKS to their own page that also open a mega menu on hover or keyboard focus.
    // Where there is no hover (touch screens), the first tap only opens the menu and a second tap goes to the page (wasOpen = was it open before this tap).
    // Pages with a photo hero (@section('hero')) start transparent with white text; all other pages get the solid bar from the start.
    $overlay = $__env->hasSection('hero');
    // Phone menu rows: the name (link) and the arrow button that opens the cards.
    $mLink = 'flex min-h-12 flex-1 items-center text-[0.95rem] font-semibold uppercase tracking-[0.08em] text-ink';
    $mToggle = '-mr-3 grid size-12 shrink-0 place-items-center text-ink [&[aria-expanded=true]>svg]:rotate-180';
@endphp
<header class="{{ $overlay ? 'nav-overlay ' : '' }}sticky top-0 z-40 bg-bar transition-colors duration-200 [&.is-open]:bg-white" :class="open && 'is-open'" x-data="{ open: false, menu: null, wasOpen: null }" x-trap.noautofocus.inert="open && window.matchMedia('(max-width: 1023px)').matches" @keydown.escape.window="open = false; menu = null" @mouseleave="menu = null" @focusout="if (! $el.contains($event.relatedTarget)) menu = null">
    {{-- Contact strip: solid charcoal band, phone and email on the left, outlined "Get a Quote" on the right (hidden once scrolled) --}}
    <div class="hidden border-b border-ink/10 bg-cream text-ink [.is-scrolled_&]:hidden lg:block">
        <div class="container-wide flex h-12 items-center justify-between gap-6">
            <ul class="flex items-center gap-6 text-sm">
                {{-- Contact details: the numbers saved in Admin > Settings win; until they are set, the placeholders below are shown --}}
                <li><a class="inline-flex items-center gap-2 hover:text-amber" href="tel:{{ $site->phone ? $site->phone_href : '+10000000000' }}">@icon('phone', 'size-4 text-amber') {{ $site->phone ?: '+1 000-000-0000' }}</a></li>
                <li><a class="inline-flex items-center gap-2 hover:text-amber" href="mailto:{{ $site->email ?: 'info@gobelgiumtrips.com' }}">@icon('mail', 'size-4 text-amber') {{ $site->email ?: 'info@gobelgiumtrips.com' }}</a></li>
            </ul>
            <button type="button" @click="$store.modal.open()" class="inline-flex min-h-8 items-center border border-ink px-4 text-sm font-semibold text-ink transition hover:bg-ink hover:text-white">Get a Quote</button>
        </div>
    </div>

    <div class="container-wide flex h-[4.5rem] items-center justify-between gap-2 sm:gap-3 lg:h-[5.5rem]">
        <a href="{{ route('home') }}" class="flex items-center" aria-label="{{ $site->brand }} home">
            @if($site->logo)
                <img src="{{ asset($site->logo) }}" alt="{{ $site->brand }}" class="nav-logo-upload h-8 w-auto min-[400px]:h-10 lg:h-12" width="160" height="40">
            @else
                <img src="{{ asset('images/logo.webp') }}?v={{ @filemtime(public_path('images/logo.webp')) }}" alt="{{ $site->brand }} home" class="logo-default h-8 w-auto min-[360px]:h-9 min-[400px]:h-11 sm:h-14 lg:h-[4.25rem]" width="484" height="152">
                <img src="{{ asset('images/logo-white.webp') }}?v={{ @filemtime(public_path('images/logo-white.webp')) }}" alt="" aria-hidden="true" class="logo-white h-8 w-auto min-[360px]:h-9 min-[400px]:h-11 sm:h-14 lg:h-[4.25rem]" width="484" height="152">
            @endif
        </a>
        <nav class="ml-auto hidden items-center lg:flex" aria-label="Main">
            <a href="{{ route('home') }}" @focus="menu = null" class="{{ $link }}">Home</a>
            {{-- Tour Types mega menu: full-width panel anchored to the sticky header; one tile per tour type with its featured trips --}}
            <div @mouseenter="menu = 'tours'" @click.outside="menu === 'tours' && (menu = null)">
                <a href="{{ route('tours.index') }}" class="{{ $link }}" :aria-expanded="menu === 'tours'" aria-controls="mega-tours-test" aria-haspopup="true" @pointerdown="wasOpen = menu === 'tours'" @focus="menu = 'tours'" @click="if (wasOpen === false && ! matchMedia('(hover: hover)').matches) { $event.preventDefault(); menu = 'tours' } wasOpen = null">Tour Types @icon('chevron-down', 'size-4')</a>
                <div id="mega-tours-test" x-cloak x-show="menu === 'tours'" x-transition.opacity.duration.150ms class="absolute inset-x-0 top-full z-50 [&_*]:!rounded-none">
                    <div class="border-t border-ink/10 bg-paper text-ink shadow-lift">
                        <div class="container-wide grid gap-x-10 gap-y-6 py-7 lg:grid-cols-4">
                            @foreach($navTypes as $t)
                                @php $featured = $t->packages->take(2); @endphp
                                <section aria-labelledby="mt-{{ $t->slug }}" class="flex min-w-0 flex-col">
                                    <a href="{{ route('tours.show', $t->slug) }}" class="group relative block aspect-[16/8] overflow-hidden bg-slate" @click="menu = null">
                                        @if($t->image)<x-photo :base="$t->image" alt="" sizes="(min-width:1024px) 26vw, 90vw" fetchpriority="low" :ratio="[1600, 800]" class="size-full transition-transform duration-500 group-hover:scale-105" />@endif
                                        <span class="absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/25 to-transparent" aria-hidden="true"></span>
                                        <span class="absolute inset-x-4 bottom-3 flex items-end justify-between gap-3">
                                            <span id="mt-{{ $t->slug }}" class="heading-face font-serif text-2xl leading-tight text-white">{{ $t->name }}</span>
                                            <span class="mb-1 grid size-8 shrink-0 place-items-center bg-aqua text-ink transition group-hover:bg-white" aria-hidden="true">@icon('arrow-right', 'size-4')</span>
                                        </span>
                                    </a>
                                    <p class="mt-3 truncate text-sm text-slate">{{ $t->menu_text ?: \Illuminate\Support\Str::limit((string) $t->summary, 40) }}</p>
                                    @if($featured->isNotEmpty())
                                        <p class="mt-4 flex items-center gap-3 text-[0.7rem] font-semibold uppercase tracking-[0.18em] text-amber-ink"><span class="h-px w-6 bg-amber" aria-hidden="true"></span>Featured trips</p>
                                        <ul class="mt-2 divide-y divide-ink/10">
                                            @foreach($featured as $p)
                                                <li>
                                                    <a href="{{ route('packages.show', $p->slug) }}" class="group/row flex items-center gap-3 py-2.5" @click="menu = null">
                                                        <span class="size-12 shrink-0 overflow-hidden bg-sky-soft">@if($p->hero_image)<x-photo :base="$p->hero_image" alt="" :widths="[480, 800]" sizes="48px" :ratio="[480, 480]" class="size-full" />@endif</span>
                                                        <span class="min-w-0 flex-1">
                                                            <span class="block truncate text-[0.95rem] font-semibold leading-snug group-hover/row:text-amber-ink">{{ $p->title }}</span>
                                                            <span class="block truncate text-xs text-slate">{{ $p->nights > 0 ? $p->nights.' nights' : '1 day' }}{{ $p->route ? ' · '.$p->route : '' }}</span>
                                                        </span>
                                                        @icon('arrow-up-right', 'size-4 shrink-0 text-slate opacity-0 transition group-hover/row:opacity-100 group-focus-visible/row:opacity-100')
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <a href="{{ route('packages.index', ['type' => $t->slug]) }}" class="mt-auto inline-flex min-h-11 items-center gap-2 pt-3 text-xs font-semibold uppercase tracking-[0.16em] text-ink underline decoration-amber decoration-2 underline-offset-4 hover:text-amber-ink" @click="menu = null">View all<span class="sr-only"> {{ $t->name }}</span> @icon('arrow-right', 'size-3.5')</a>
                                </section>
                            @endforeach
                        </div>
                        <div class="border-t border-ink/10 bg-cream">
                            <div class="container-wide flex items-center justify-between gap-4 py-3">
                                <p class="text-sm text-ink">Not sure which way to travel suits you? Tell us what you like and we will suggest one.</p>
                                <x-button square variant="cta" size="sm" @click="menu = null; $store.modal.open()">Get a Quote</x-button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Destinations and Travel Styles mega menus (layout copied from the client's references): a warm cream panel with an intro column on the left
                 (label, two-colour heading, text, "view all" link) and the places or styles on the right, then a slim strip with a compass, an italic line and an orange CTA button (green on hover).
                 Both menus use the same layout: the first four items as photo cards with the name, a short line and an orange arrow.
                 Every card links to its own page. (No <section> elements in here: the menu tests count those.) --}}
            @php
                $megas = [
                    ['destinations', 'Destinations', $navDestinations, 'destinations.show', 'destinations.index', 'Explore Belgium', 'Explore Our *Destinations*', 'From historic cities to quiet river valleys: pick a place to see its page and the trips that visit it.', 'View all destinations', 'Plan your journey through Belgium.', 'Get a Quote'],
                    ['styles', 'Travel Styles', $navStyles, 'travel-styles.show', 'travel-styles.index', 'Travel Styles', 'Find Your *Travel Style*', 'Pick the kind of trip you want and see the journeys built around it.', 'Explore all styles', 'Tailor your journey through Belgium.', 'Get a Quote'],
                ];
            @endphp
            @foreach($megas as [$key, $title, $navItems, $showRoute, $indexRoute, $eyebrow, $heading, $blurb, $viewAll, $stripText, $stripButton])
                <div @mouseenter="menu = '{{ $key }}'" @click.outside="menu === '{{ $key }}' && (menu = null)">
                    <a href="{{ route($indexRoute) }}" class="{{ $link }}" :aria-expanded="menu === '{{ $key }}'" aria-controls="mega-{{ $key }}-test" aria-haspopup="true" @pointerdown="wasOpen = menu === '{{ $key }}'" @focus="menu = '{{ $key }}'" @click="if (wasOpen === false && ! matchMedia('(hover: hover)').matches) { $event.preventDefault(); menu = '{{ $key }}' } wasOpen = null">{{ $title }} @icon('chevron-down', 'size-4')</a>
                    <div id="mega-{{ $key }}-test" x-cloak x-show="menu === '{{ $key }}'" x-transition.opacity.duration.150ms class="absolute inset-x-0 top-full z-50 [&_*]:!rounded-none">
                        <div class="relative isolate overflow-hidden border-t border-ink/10 bg-cream text-ink shadow-lift">
                            {{-- faint outlined sketch of Belgian buildings, bottom left only (nothing behind the button) --}}
                            <img src="{{ asset('images/decor/belgium-outline.webp') }}" alt="" width="1500" height="1000" loading="lazy" decoding="async" class="pointer-events-none absolute -bottom-6 -left-10 -z-10 hidden h-auto w-[26rem] opacity-[0.3] [mask-image:linear-gradient(to_top,#000_40%,transparent)] lg:block" aria-hidden="true">

                            <div class="container-wide grid gap-8 py-8 lg:grid-cols-[16rem_1fr] xl:grid-cols-[19rem_1fr] xl:gap-12">
                                <div class="flex flex-col">
                                    <p class="flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.22em] text-ink"><span class="h-px w-10 bg-amber" aria-hidden="true"></span>{{ $eyebrow }}</p>
                                    <p class="heading-face mt-5 font-serif text-[2.1rem] leading-[1.1] text-ink">@heading($heading)</p>
                                    <p class="mt-5 max-w-xs text-[0.95rem] leading-relaxed text-ink/85">{{ $blurb }}</p>
                                    <a href="{{ route($indexRoute) }}" class="group mt-6 inline-flex items-center gap-4 self-start text-sm font-semibold text-ink hover:text-amber-ink" @click="menu = null"><span class="border-b-2 border-amber pb-1">{{ $viewAll }}</span>@icon('arrow-right', 'size-5 text-amber transition-transform group-hover:translate-x-1')</a>
                                </div>

                                {{-- the first four, as portrait-ish photo cards (the "view all" link leads to the rest) --}}
                                <ul class="grid grid-cols-2 gap-5 lg:grid-cols-4">
                                    @foreach($navItems->take(4) as $it)
                                        <li>
                                            <a href="{{ route($showRoute, $it->slug) }}" class="group block" @click="menu = null">
                                                <span class="block aspect-[4/3] overflow-hidden bg-sky-soft min-[1400px]:aspect-[1/1]">@if($it->image)<x-photo :base="$it->image" alt="" sizes="(min-width:1024px) 20vw, 44vw" fetchpriority="low" :ratio="[1600, 1200]" class="size-full transition-transform duration-500 group-hover:scale-105" style="object-position: {{ $it->image_focus ?: '50% 50%' }}" />@endif</span>
                                                <span class="heading-face mt-3 block font-serif text-xl leading-tight">{{ $it->name }}</span>
                                                <span class="mt-1 line-clamp-2 block text-sm leading-snug text-slate">{{ $it->description }}</span>
                                                <span class="mt-3 inline-block text-amber" aria-hidden="true">@icon('arrow-right', 'size-5 transition-transform group-hover:translate-x-1')</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="border-t border-ink/10">
                                <div class="container-wide flex flex-wrap items-center gap-x-6 gap-y-3 py-4">
                                    @icon('compass', 'size-7 shrink-0 text-ink')
                                    <p class="font-serif text-lg italic text-ink">{{ $stripText }}</p>
                                    <span class="mx-auto hidden h-8 w-px bg-ink/20 sm:block" aria-hidden="true"></span>
                                    <x-button square variant="cta" size="sm" icon="arrow-right" @click="menu = null; $store.modal.open()">{{ $stripButton }}</x-button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
            {{-- About Us mega menu: photo panel on the left, four image cards on the right --}}
            <div @mouseenter="menu = 'about'" @click.outside="menu === 'about' && (menu = null)">
                <a href="{{ route('about') }}" class="{{ $link }}" :aria-expanded="menu === 'about'" aria-controls="mega-about-test" aria-haspopup="true" @pointerdown="wasOpen = menu === 'about'" @focus="menu = 'about'" @click="if (wasOpen === false && ! matchMedia('(hover: hover)').matches) { $event.preventDefault(); menu = 'about' } wasOpen = null">About Us @icon('chevron-down', 'size-4')</a>
                <div id="mega-about-test" x-cloak x-show="menu === 'about'" x-transition.opacity.duration.150ms class="absolute inset-x-0 top-full z-50 [&_*]:!rounded-none">
                    <div class="border-t border-ink/10 bg-cream text-ink shadow-lift">
                        <div class="grid lg:grid-cols-[20rem_1fr] xl:grid-cols-[24rem_1fr]">
                            <div class="on-dark relative isolate flex min-h-[20rem] flex-col justify-end overflow-hidden bg-ink p-8 text-white">
                                <x-photo base="images/photos/about-menu-ypres" alt="" :widths="[480, 800, 1280]" sizes="(min-width:1280px) 48rem, 80rem" fetchpriority="low" :ratio="[1920, 1080]" class="absolute inset-0 -z-20 size-full object-[53%_50%]" />
                                <span class="absolute inset-0 -z-10 bg-gradient-to-t from-ink/90 via-ink/55 to-ink/25" aria-hidden="true"></span>
                                <p class="flex items-center gap-4 text-xs font-semibold uppercase tracking-[0.22em] text-white"><span class="h-px w-10 bg-amber" aria-hidden="true"></span>Get to know us</p>
                                <p class="heading-face mt-4 font-serif text-3xl font-light leading-tight text-white">@heading('Plan *With Peace of Mind*')</p>
                                <p class="mt-4 text-[0.95rem] leading-relaxed text-white/95">Learn about our team, read what travelers say and find the answers that make your Belgium trip smooth and stress-free.</p>
                            </div>
                            <ul class="grid gap-5 p-6 sm:grid-cols-2 xl:grid-cols-4 xl:p-8">
                                @foreach($aboutItems as [$label, $url, $img, $text, $focus])
                                    <li>
                                        <a href="{{ $url }}" class="group flex h-full flex-col overflow-hidden bg-paper shadow-card transition hover:-translate-y-0.5 hover:shadow-lift" @click="menu = null">
                                            <span class="relative block aspect-[4/3] overflow-hidden bg-sky-soft"><x-photo :base="$img" alt="" :widths="[480, 800, 1280]" sizes="(min-width:1280px) 24vw, 52vw" fetchpriority="low" :ratio="[1600, 1200]" class="size-full transition-transform duration-500 group-hover:scale-105" style="object-position: {{ $focus }}" /></span>
                                            <span class="flex flex-1 flex-col p-5">
                                                <span class="heading-face font-serif text-xl leading-tight">{{ $label }}</span>
                                                <span class="mt-2 text-sm leading-relaxed text-slate">{{ $text }}</span>
                                                <span class="mt-auto inline-flex items-center gap-2 pt-4 text-xs font-semibold uppercase tracking-[0.16em] text-amber-ink">Learn more @icon('arrow-right', 'size-3.5 transition-transform group-hover:translate-x-1')</span>
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>            <a href="{{ route('contact') }}" @mouseenter="menu = null" @focus="menu = null" class="{{ $link }}">Contact Us</a>
        </nav>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
            {{-- Phones and tablets: Call and Get a Quote are always visible, without opening the menu --}}
            <a href="tel:{{ $site->phone ? $site->phone_href : '+10000000000' }}" class="nav-menu-btn grid size-10 place-items-center border border-current text-ink hover:bg-ink/5 min-[400px]:size-11 lg:hidden" aria-label="Call us">@icon('phone', 'size-5')</a>
            <button type="button" @click="open = false; $store.modal.open()" class="inline-flex min-h-10 items-center whitespace-nowrap bg-cta px-2 text-xs font-semibold text-white transition hover:bg-cta-hover min-[360px]:px-2.5 min-[400px]:min-h-11 min-[400px]:px-3.5 min-[400px]:text-sm lg:hidden">Get a Quote</button>
            <x-button square variant="cta" size="sm" class="!hidden [.is-scrolled_&]:lg:!inline-flex" @click="$store.modal.open()">Get a Quote</x-button>
            <button type="button" class="nav-menu-btn grid size-10 place-items-center rounded-full min-[400px]:size-11 text-ink hover:bg-ink/5 lg:hidden" @click="open = !open" :aria-expanded="open" aria-controls="mobile-nav-test" aria-label="Menu">@icon('menu')</button>
        </div>
    </div>

    {{-- Phone menu (layout copied from the client's reference): big uppercase links with hairline dividers. For Tour Types, Destinations, Travel Styles and
         About Us the name is a link to that page and the arrow button beside it opens the photo cards. "All packages" button and a full-width quote button.
         Only one section is open at a time. --}}
    <nav id="mobile-nav-test" x-cloak x-show="open" x-transition.opacity x-data="{ sub: null }" class="max-h-[calc(100dvh-4.5rem)] overflow-y-auto bg-white lg:hidden" aria-label="Mobile">
        <ul class="container-wide pb-5 pt-1">
            <li class="border-b border-ink/10"><a href="{{ route('home') }}" class="flex min-h-12 items-center text-[0.95rem] font-semibold uppercase tracking-[0.08em] text-ink">Home</a></li>

            <li class="border-b border-ink/10">
                <div class="flex items-center">
                    <a href="{{ route('tours.index') }}" class="{{ $mLink }}">Tour Types</a>
                    <button type="button" @click="sub = sub === 'tours' ? null : 'tours'" :aria-expanded="sub === 'tours'" aria-controls="m-sub-tours" aria-label="Show tour types" class="{{ $mToggle }}">@icon('chevron-down', 'size-5 transition-transform duration-200')</button>
                </div>
                <div id="m-sub-tours" class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" style="grid-template-rows: 0fr" :style="sub === 'tours' ? 'grid-template-rows: 1fr' : 'grid-template-rows: 0fr'" :inert="sub !== 'tours'" inert><div class="min-h-0 space-y-3 overflow-hidden"><div class="space-y-3 pb-4">
                    @foreach($navTypes as $t)
                        <a href="{{ route('tours.show', $t->slug) }}" class="flex items-center gap-4 border border-amber/40 bg-white p-2.5">
                            <span class="size-[4.5rem] shrink-0 overflow-hidden bg-sky-soft">@if($t->image)<x-photo :base="$t->image" alt="" :widths="[480, 800]" sizes="72px" :ratio="[480, 480]" class="size-full" />@endif</span>
                            <span class="min-w-0">
                                <span class="heading-face block font-display text-[1.15rem] leading-tight text-ink">{{ $t->name }}</span>
                                <span class="mt-1 line-clamp-3 block text-[0.85rem] leading-snug text-slate">{{ $t->summary ?: $t->menu_text }}</span>
                            </span>
                        </a>
                    @endforeach
                    <a href="{{ route('packages.index') }}" class="flex min-h-11 items-center justify-between bg-amber/20 px-4 text-sm font-semibold uppercase tracking-[0.1em] text-amber-ink">All packages @icon('arrow-right', 'size-4')</a>
                </div></div></div>
            </li>

            @foreach([['destinations', 'Destinations', $navDestinations, 'destinations.show', 'destinations.index'], ['styles', 'Travel Styles', $navStyles, 'travel-styles.show', 'travel-styles.index']] as [$key, $title, $navItems, $showRoute, $indexRoute])
                <li class="border-b border-ink/10">
                    <div class="flex items-center">
                        <a href="{{ route($indexRoute) }}" class="{{ $mLink }}">{{ $title }}</a>
                        <button type="button" @click="sub = sub === '{{ $key }}' ? null : '{{ $key }}'" :aria-expanded="sub === '{{ $key }}'" aria-controls="m-sub-{{ $key }}" aria-label="Show {{ strtolower($title) }}" class="{{ $mToggle }}">@icon('chevron-down', 'size-5 transition-transform duration-200')</button>
                    </div>
                    <div id="m-sub-{{ $key }}" class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" style="grid-template-rows: 0fr" :style="sub === '{{ $key }}' ? 'grid-template-rows: 1fr' : 'grid-template-rows: 0fr'" :inert="sub !== '{{ $key }}'" inert><div class="min-h-0 space-y-3 overflow-hidden"><div class="space-y-3 pb-4">
                        @foreach($navItems as $it)
                            <a href="{{ route($showRoute, $it->slug) }}" class="flex items-center gap-4 border border-amber/40 bg-white p-2.5">
                                <span class="size-[4.5rem] shrink-0 overflow-hidden bg-sky-soft">@if($it->image)<x-photo :base="$it->image" alt="" :widths="[480, 800]" sizes="72px" :ratio="[480, 480]" class="size-full" style="object-position: {{ $it->image_focus ?: '50% 50%' }}" />@endif</span>
                                <span class="min-w-0">
                                    <span class="heading-face block font-display text-[1.15rem] leading-tight text-ink">{{ $it->name }}</span>
                                    <span class="mt-1 line-clamp-3 block text-[0.85rem] leading-snug text-slate">{{ $it->description }}</span>
                                </span>
                            </a>
                        @endforeach
                        <a href="{{ route($indexRoute) }}" class="flex min-h-11 items-center justify-between bg-amber/20 px-4 text-sm font-semibold uppercase tracking-[0.1em] text-amber-ink">All {{ strtolower($title) }} @icon('arrow-right', 'size-4')</a>
                    </div></div></div>
                </li>
            @endforeach
            <li class="border-b border-ink/10">
                <div class="flex items-center">
                    <a href="{{ route('about') }}" class="{{ $mLink }}">About Us</a>
                    <button type="button" @click="sub = sub === 'about' ? null : 'about'" :aria-expanded="sub === 'about'" aria-controls="m-sub-about" aria-label="Show About Us pages" class="{{ $mToggle }}">@icon('chevron-down', 'size-5 transition-transform duration-200')</button>
                </div>
                <div id="m-sub-about" class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" style="grid-template-rows: 0fr" :style="sub === 'about' ? 'grid-template-rows: 1fr' : 'grid-template-rows: 0fr'" :inert="sub !== 'about'" inert><div class="min-h-0 space-y-3 overflow-hidden"><div class="space-y-3 pb-4">
                    @foreach($aboutItems as [$label, $url, $img, $text, $focus])
                        <a href="{{ $url }}" class="flex items-center gap-4 border border-amber/40 bg-white p-2.5">
                            <span class="size-[4.5rem] shrink-0 overflow-hidden bg-sky-soft"><x-photo :base="$img" alt="" :widths="[480, 800]" sizes="128px" :ratio="[480, 480]" class="size-full" style="object-position: {{ $focus }}" /></span>
                            <span class="min-w-0">
                                <span class="heading-face block font-display text-[1.15rem] leading-tight text-ink">{{ $label }}</span>
                                <span class="mt-1 line-clamp-3 block text-[0.85rem] leading-snug text-slate">{{ $text }}</span>
                            </span>
                        </a>
                    @endforeach
                </div></div></div>
            </li>

            <li class="border-b border-ink/10"><a href="{{ route('contact') }}" class="flex min-h-12 items-center text-[0.95rem] font-semibold uppercase tracking-[0.08em] text-ink">Contact Us</a></li>

            <li class="pt-4"><x-button square variant="cta" class="w-full uppercase tracking-[0.12em]" @click="open = false; $store.modal.open()">Get a Quote</x-button></li>
        </ul>
    </nav>
</header>
