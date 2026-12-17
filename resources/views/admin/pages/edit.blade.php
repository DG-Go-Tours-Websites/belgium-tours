@extends('layouts.admin')
@section('title', 'Edit '.$page->title)
@section('heading', 'Edit page: '.$page->title)

@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="max-w-4xl space-y-6">
    @csrf @method('PUT')
    <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
        <h2 class="text-xl">Page</h2>
        <x-admin.input name="title" label="Page heading" :value="$page->title" :required="true" />
        @if(! in_array($page->slug, ['home', 'tours', 'travel-styles'], true))<x-admin.rich name="body" label="Content" :value="$page->body" />@endif
        @if($page->slug === 'terms' || $page->slug === 'privacy')<p class="rounded-lg bg-amber/30 p-3 text-sm">Type [Company Name] anywhere and it becomes your legal company name. If you change the legal wording, also bump the terms version in config/gotour.php so new enquiries record which version they agreed to.</p>@endif
    </section>

    @if(in_array($page->slug, ['about', 'contact', 'tours', 'destinations', 'travel-styles', 'team', 'testimonials', 'faqs'], true))
        @php $d = \App\Support\PlaceContent::OVERVIEW[$page->slug] ?? null; @endphp
        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
            <h2 class="text-xl">Banner at the top of the page</h2>
            @if($page->slug !== 'contact')<x-admin.input name="content[hero_headline]" label="Headline (put *asterisks* round the accent words)" :value="$page->block('hero_headline')" :help="$d ? 'Blank uses: '.$d['hero_headline'] : null" />@endif
            <x-admin.textarea name="content[hero_sub]" label="Short description under the heading" :value="$page->block('hero_sub')" :rows="2" help="Blank uses the standard wording." />
            <div class="space-y-2 rounded-xl border-2 border-dashed border-slate/30 p-4">
                <p class="text-sm font-semibold">{{ $d ? 'Hero section image' : 'Banner photo' }}</p>
                @php $heroBase = $page->block('hero_image', $d['hero_image'] ?? \App\Support\InfoPages::BANNERS[$page->slug][0] ?? 'images/photos/bruges-market'); @endphp
                <x-photo :base="$heroBase" :alt="$page->block('hero_image_alt')" sizes="240px" class="h-32 w-48 rounded-xl" />
                @if($page->block('hero_image'))<label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="hero_image_remove" value="1" class="accent-ink"> Remove this photo and use the standard one</label>@endif
                <input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp" class="block text-sm">
                <x-admin.input name="content[hero_image_alt]" label="Describe the photo (alt text, required with a new photo)" :value="$page->block('hero_image_alt')" />
                <p class="text-xs text-slate">Wide photos work best. Free-licence or your own photos only.</p>
            </div>
            @if($d)
                <x-admin.input name="content[hero_button_label]" label="Hero button text" :value="$page->block('hero_button_label')" help="Leave blank for no button." />
                <x-admin.input name="content[hero_button_link]" label="Hero button link" :value="$page->block('hero_button_link')" help="For example /packages. Blank opens the quote popup." />
            @endif
        </section>
    @endif

    @if(in_array($page->slug, ['tours', 'destinations', 'travel-styles'], true))
        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
            <h2 class="text-xl">Section with the cards</h2>
            <x-admin.input name="content[cards_heading]" label="Headline (put *asterisks* round the accent words)" :value="$page->block('cards_heading')" />
        </section>
    @endif

    @if($d = \App\Support\PlaceContent::OVERVIEW[$page->slug] ?? null)
        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
            <h2 class="text-xl">Closing band</h2>
            <x-admin.input name="content[cta_label]" label="Small label" :value="$page->block('cta_label')" :help="'Blank uses: '.$d['cta_label']" />
            <x-admin.input name="content[cta_heading]" label="Closing headline (put *asterisks* round the accent words)" :value="$page->block('cta_heading')" :help="'Blank uses: '.$d['cta_heading']" />
            <x-admin.textarea name="content[cta_text]" label="Closing text" :value="$page->block('cta_text')" :rows="2" help="Blank uses the standard wording." />
        </section>
    @endif

    @if($page->slug === 'about')
        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
            <h2 class="text-xl">Tailor-made in Belgium</h2>
            <p class="text-sm text-slate">The section straight under the banner. Its two photos are fixed (ask a developer to change them). The home page has its own wording in Pages > Homepage.</p>
            @foreach(\App\Support\AboutTailor::DEFAULTS as $key => $default)
                @php $label = match (true) { $key === 'tm_eyebrow' => 'Small label', $key === 'tm_heading' => 'Headline (put *asterisks* round the accent words)', $key === 'tm_sub' => 'Text', str_ends_with($key, '_title') => 'Point '.substr($key, 3, 1).': title', default => 'Point '.substr($key, 3, 1).': text' }; @endphp
                @if($key === 'tm_sub' || str_ends_with($key, '_text'))<x-admin.textarea :name="'content['.$key.']'" :label="$label" :value="$page->block($key, $default)" :rows="$key === 'tm_sub' ? 3 : 2" />
                @else<x-admin.input :name="'content['.$key.']'" :label="$label" :value="$page->block($key, $default)" />@endif
            @endforeach
        </section>
        <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
            <h2 class="text-xl">What Sets Us Apart (four points)</h2>
            <x-admin.input name="content[apart_eyebrow]" label="Small label above the headline (optional)" :value="$page->block('apart_eyebrow')" />
            <x-admin.textarea name="content[apart_sub]" label="Intro text under the headline (optional)" :value="$page->block('apart_sub')" :rows="2" />
            @foreach(\App\Support\AboutApart::DEFAULTS as $key => $default)
                @if(str_ends_with($key, '_text'))<x-admin.textarea :name="'content['.$key.']'" :label="'Point '.substr($key, 6, 1).': text'" :value="$page->block($key, $default)" :rows="2" />
                @else<x-admin.input :name="'content['.$key.']'" :label="$key === 'apart_heading' ? 'Headline (put *asterisks* round the accent words)' : 'Point '.substr($key, 6, 1).': title'" :value="$page->block($key, $default)" />@endif
            @endforeach
        </section>
    @endif

    @if($page->slug === 'home')
        @include('admin.pages.home')
    @endif

    <section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card">
        <h2 class="text-xl">Search and sharing</h2>
        <x-admin.input name="seo_title" label="Page title for Google" :value="$page->seo_title" help="Around 60 characters." />
        <x-admin.textarea name="meta_description" label="Description for Google" :value="$page->meta_description" :rows="2" help="Around 155 characters." />
        <x-admin.check name="noindex" label="Hide this page from search engines" :checked="$page->noindex" />
    </section>
    <div class="flex gap-3"><x-button type="submit">Save page</x-button><x-button :href="route('admin.pages.index')" variant="outline">Back</x-button></div>
</form>
@endsection
