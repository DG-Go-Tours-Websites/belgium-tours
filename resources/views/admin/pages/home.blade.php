{{-- Admin > Pages > Homepage: hero photos, then one box per home page section (the fields are listed in App\Support\HomeContent). --}}
@php
    $content = $page->content ?? [];
    $slideRows = old('slides_present') ? array_values((array) old('slides', [])) : \App\Support\HomeContent::slides($page);
    $slideRows = collect($slideRows)->map(fn ($s, $i) => ['id' => $i, 'image' => $s['image'] ?? '', 'alt' => $s['alt'] ?? '', 'preview' => filled($s['image'] ?? '') ? asset($s['image'].'-480.webp') : ''])->all();
    $known = \App\Support\HomeContent::fields();
    $tiles = old('gallery_present') ? array_values((array) old('gallery', [])) : \App\Support\HomeContent::gallery($page);
    $tiles = collect($tiles)->map(fn ($t, $i) => ['id' => $i, 'image' => $t['image'] ?? '', 'name' => $t['name'] ?? '', 'preview' => filled($t['image'] ?? '') ? asset($t['image'].'-480.webp') : ''])->all();
@endphp

<p class="text-slate">Change anything and press "Save page". A box left blank shows the standard wording (optional ones stay empty). Every change is kept under History. The phone number, email, logo and footer text are under Settings.</p>

<section class="space-y-4 rounded-2xl bg-paper p-6 shadow-card" x-data="{
        slides: {{ \Illuminate\Support\Js::from($slideRows) }},
        next: {{ count($slideRows) }},
        add() { this.slides.push({ id: this.next++, image: '', alt: '', preview: '' }); },
        move(i, by) { const [s] = this.slides.splice(i, 1); this.slides.splice(i + by, 0, s); },
        pick(s, event) { const f = event.target.files[0]; if (f) s.preview = URL.createObjectURL(f); },
    }">
    <h2 class="text-xl">Hero photos (slideshow)</h2>
    <p class="text-sm text-slate">Shown in this order, up to {{ \App\Support\HomeContent::MAX_SLIDES }}. Use wide landscape photos, at least 1600 pixels wide (JPG, PNG or WebP, up to 8 MB); they are resized and compressed for you. If you remove them all, the standard three come back.</p>
    <template x-if="true"><input type="hidden" name="slides_present" value="1"></template>
    @foreach($errors->get('slides*') as $messages)<p class="text-sm font-semibold text-red-800">{{ $messages[0] }}</p>@endforeach
    <ol class="space-y-3">
        <template x-for="(s, i) in slides" :key="s.id">
            <li class="flex flex-col gap-4 rounded-xl border-2 border-dashed border-slate/30 p-4 sm:flex-row">
                <img x-show="s.preview" :src="s.preview" alt="" class="h-28 w-48 shrink-0 rounded-xl object-cover">
                <div class="min-w-0 flex-1 space-y-2">
                    <p class="text-sm font-semibold" x-text="'Photo ' + (i + 1)"></p>
                    <input type="hidden" :name="'slides[' + i + '][image]'" :value="s.image">
                    <label class="block text-sm"><span class="mb-1 block" x-text="s.image ? 'Replace photo' : 'Upload photo'"></span>
                        <input type="file" :name="'slides[' + i + '][file]'" accept="image/jpeg,image/png,image/webp" class="block text-sm" @change="pick(s, $event)"></label>
                    <label class="block text-sm font-semibold">Describe the photo (alt text)
                        <input type="text" :name="'slides[' + i + '][alt]'" x-model="s.alt" maxlength="200" required class="mt-1 block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 font-normal focus:border-ink focus:outline-none"></label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="min-h-11 rounded-xl border-2 border-ink/20 px-3 text-sm font-semibold disabled:opacity-30" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Move photo ' + (i + 1) + ' up'">&uarr; Move up</button>
                        <button type="button" class="min-h-11 rounded-xl border-2 border-ink/20 px-3 text-sm font-semibold disabled:opacity-30" :disabled="i === slides.length - 1" @click="move(i, 1)" :aria-label="'Move photo ' + (i + 1) + ' down'">&darr; Move down</button>
                        <button type="button" class="min-h-11 px-2 text-sm font-semibold text-red-800 underline" @click="slides.splice(i, 1)" :aria-label="'Remove photo ' + (i + 1)">Remove</button>
                    </div>
                </div>
            </li>
        </template>
    </ol>
    <button type="button" class="min-h-11 rounded-xl border-2 border-dashed border-ink/30 px-4 text-sm font-semibold hover:border-ink" x-show="slides.length < {{ \App\Support\HomeContent::MAX_SLIDES }}" @click="add()">Add photo</button>
</section>

@foreach(\App\Support\HomeContent::sections() as $id => $section)
    <details class="rounded-2xl bg-paper p-6 shadow-card" @if($id === 'hero' || $id === 'dest' || $errors->has('gallery*') || $errors->hasAny(\Illuminate\Support\Arr::flatten(array_map(fn ($k) => ["content.$k", "content.{$k}_alt", "photos.$k"], array_keys($section['fields']))))) open @endif>
        <summary class="min-h-8 cursor-pointer font-display text-xl font-semibold">{{ $section['title'] }}</summary>
        <div class="mt-4 space-y-4">
            @if($section['note'])<p class="text-sm text-slate">{{ $section['note'] }}</p>@endif
            @if($id === 'dest')@include('admin.pages.gallery')@endif
            @foreach($section['fields'] as $key => $field)
                @if($field[1] === 'image')
                    @php [$base, $alt] = filled($content[$key] ?? null) ? [$content[$key], $content[$key.'_alt'] ?? ''] : [$field[2], $field[3]]; @endphp
                    <div class="space-y-2 rounded-xl border-2 border-dashed border-slate/30 p-4">
                        <p class="text-sm font-semibold">{{ $field[0] }}</p>
                        <x-photo :base="$base" alt="" sizes="192px" :widths="[480, 800]" class="h-28 w-48 rounded-xl" />
                        <input type="file" name="photos[{{ $key }}]" accept="image/jpeg,image/png,image/webp" aria-label="Replace: {{ $field[0] }}" class="block text-sm">
                        @error('photos.'.$key)<p class="text-sm font-semibold text-red-800">{{ $message }}</p>@enderror
                        @if($field[3] !== '')<x-admin.input :name="'content['.$key.'_alt]'" label="Describe the photo (alt text, required with a new photo)" :value="$alt" />@endif
                        @if(filled($content[$key] ?? null))<x-admin.check :name="'reset['.$key.']'" label="Go back to the standard photo" />@endif
                    </div>
                @else
                    @php $value = array_key_exists($key, $content) ? (string) $content[$key] : $field[2]; @endphp
                    @if($field[1] === 'textarea')<x-admin.textarea :name="'content['.$key.']'" :label="$field[0]" :value="$value" :rows="2" />
                    @else<x-admin.input :name="'content['.$key.']'" :label="$field[0]" :value="$value" />@endif
                @endif
            @endforeach
        </div>
    </details>
@endforeach

{{-- Stored wording the current home page no longer shows: still used by the Journal band on About Us and by the previous design at /homepage-test --}}
@php
    $other = \Illuminate\Support\Arr::except($content, array_merge(array_keys($known), ['why_cta', 'qb_cta', 'steps_cta', 'gal_cta', 'faq_cta', 'journey_cta']));
    $other = array_filter($other, fn ($k) => ! preg_match('/^(gallery_\d_(image|name)|hero_slide_\d_(image|alt)|(tailor_image|tailor_image_small|wcu_image|calm_image|pay_\d_image)(_alt)?)$/', $k), ARRAY_FILTER_USE_KEY);
@endphp
@if($other)
    <details class="rounded-2xl bg-paper p-6 shadow-card">
        <summary class="min-h-8 cursor-pointer font-display text-xl font-semibold">Other stored wording (not on the home page)</summary>
        <div class="mt-4 space-y-4">
            <p class="text-sm text-slate">The "Blog" boxes head the Journal band on About Us. The rest belong to the previous design kept at /homepage-test.</p>
            @foreach($other as $key => $val)
                @if(strlen((string) $val) > 90)<x-admin.textarea :name="'content['.$key.']'" :label="ucfirst(str_replace('_', ' ', $key))" :value="$val" :rows="3" />
                @else<x-admin.input :name="'content['.$key.']'" :label="ucfirst(str_replace('_', ' ', $key))" :value="$val" />@endif
            @endforeach
        </div>
    </details>
@endif
