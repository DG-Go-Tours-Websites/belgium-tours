@props(['name', 'value' => [], 'noun', 'max', 'points' => false])
{{-- Rows with a title, a description and a photo (highlights and itinerary days): add, move up or down, remove.
     Posts name[i][title|text|image|image_alt|file] (and points, one per line) in the order shown. --}}
@php
    // After a failed save keep what was typed (files have to be chosen again).
    $rows = array_values((array) (old($name.'_present') ? old($name, []) : ($value ?? [])));
    $rows = array_map(fn ($r) => [
        'title' => $r['title'] ?? '', 'text' => $r['text'] ?? '',
        'points' => implode("\n", (array) ($r['points'] ?? [])),
        'image' => $r['image'] ?? '', 'image_alt' => $r['image_alt'] ?? '',
        'src' => empty($r['image']) ? '' : asset($r['image'].'-480.webp'),
    ], $rows);
    $field = 'mt-1 block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 font-normal focus:border-ink focus:outline-none';
    $arrow = 'grid size-11 place-items-center rounded-xl border-2 border-ink/20 disabled:opacity-30';
@endphp
<div x-data="{
    rows: {{ \Illuminate\Support\Js::from($rows) }}.map((r, id) => ({ ...r, id })),
    next: {{ count($rows) }},
    add() { this.rows.push({ id: this.next++, title: '', text: '', points: '', image: '', image_alt: '', src: '' }); },
    move(i, by) { const [row] = this.rows.splice(i, 1); this.rows.splice(i + by, 0, row); },
    preview(row, input) {
        const file = input.files[0];
        if (! file) return;
        // A file the server would refuse stops the whole save and loses every photo chosen, so say so straight away
        if (file.size > 8 * 1024 * 1024 || ! ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            alert('Please choose a JPG, PNG or WebP photo of up to 8 MB.');
            input.value = '';
            return;
        }
        row.src = URL.createObjectURL(file);
    },
    clearPhoto(row, button) { button.closest('li').querySelector('input[type=file]').value = ''; row.image = ''; row.src = ''; },
}" class="space-y-3">
    {{-- Built by the script, so a page where the script failed can never wipe the saved rows. --}}
    <template x-if="true"><input type="hidden" name="{{ $name }}_present" value="1"></template>
    <ol class="space-y-3">
        <template x-for="(row, i) in rows" :key="row.id">
            <li class="space-y-3 rounded-xl border-2 border-slate/20 p-4">
                <p class="text-sm font-semibold uppercase tracking-wider"><span>{{ ucfirst($noun) }} </span><span x-text="i + 1"></span></p>
                <label class="block text-sm font-semibold">Title
                    <input type="text" :name="'{{ $name }}[' + i + '][title]'" x-model="row.title" class="{{ $field }}"></label>
                <label class="block text-sm font-semibold">{{ $points ? 'What happens' : 'Short description' }}
                    <textarea :name="'{{ $name }}[' + i + '][text]'" x-model="row.text" rows="{{ $points ? 3 : 2 }}" class="{{ $field }}"></textarea></label>
                @if($points)
                    <label class="block text-sm font-semibold">Bullet points (optional, one per line)
                        <textarea :name="'{{ $name }}[' + i + '][points]'" x-model="row.points" rows="2" class="{{ $field }}"></textarea></label>
                @endif
                <div class="space-y-2 rounded-xl border-2 border-dashed border-slate/30 p-3">
                    <img x-show="row.src" :src="row.src" alt="" class="h-32 w-48 rounded-xl object-cover">
                    <input type="hidden" :name="'{{ $name }}[' + i + '][image]'" :value="row.image">
                    <label class="block text-sm font-semibold"><span x-text="row.src ? 'Replace photo' : 'Choose photo'"></span>
                        <input type="file" :name="'{{ $name }}[' + i + '][file]'" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm" @change="preview(row, $el)"></label>
                    <label class="block text-sm font-semibold">Describe the photo (alt text, required with a photo)
                        <input type="text" :name="'{{ $name }}[' + i + '][image_alt]'" x-model="row.image_alt" maxlength="200" :required="!! row.src" class="{{ $field }}"></label>
                    <button type="button" x-show="row.src" class="min-h-11 text-sm font-semibold text-red-800 underline" @click="clearPhoto(row, $el)">Remove photo</button>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" class="{{ $arrow }}" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Move {{ $noun }} ' + (i + 1) + ' up'">&uarr;</button>
                    <button type="button" class="{{ $arrow }}" :disabled="i === rows.length - 1" @click="move(i, 1)" :aria-label="'Move {{ $noun }} ' + (i + 1) + ' down'">&darr;</button>
                    <button type="button" class="min-h-11 px-2 text-sm font-semibold text-red-800 underline" @click="rows.splice(i, 1)">Remove {{ $noun }}</button>
                </div>
            </li>
        </template>
    </ol>
    @if($errors->any() && old($name.'_present'))<p class="text-sm font-semibold text-red-800">The package was not saved. Please choose any new photos again, then save.</p>@endif
    <button type="button" class="min-h-11 rounded-xl border-2 border-dashed border-ink/30 px-4 text-sm font-semibold hover:border-ink" x-show="rows.length < {{ $max }}" @click="add()">Add a {{ $noun }}</button>
    @foreach($errors->get($name.'*') as $messages)<p class="text-sm font-semibold text-red-800">{{ $messages[0] }}</p>@endforeach
</div>
