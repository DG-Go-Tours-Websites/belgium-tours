@props(['name', 'label', 'value' => [], 'help' => null])
{{-- Photos with alt text: add, replace, move up or down, remove. Posts name[i][image|alt|file] in the order shown. --}}
@php
    // After a failed save keep the order and descriptions (files have to be chosen again).
    $rows = array_values((array) (old($name.'_present') ? old($name, []) : ($value ?? [])));
    $rows = array_map(fn ($r) => ['image' => $r['image'] ?? '', 'alt' => $r['alt'] ?? '', 'src' => empty($r['image']) ? '' : asset($r['image'].'-480.webp')], $rows);
@endphp
<fieldset x-data="{
    rows: {{ \Illuminate\Support\Js::from($rows) }}.map((r, id) => ({ ...r, id })),
    next: {{ count($rows) }},
    add() { this.rows.push({ id: this.next++, image: '', alt: '', src: '' }); },
    move(i, by) { const [row] = this.rows.splice(i, 1); this.rows.splice(i + by, 0, row); },
}">
    <legend class="mb-1 text-sm font-semibold">{{ $label }}</legend>
    @if($help)<p class="mb-2 text-sm text-slate">{{ $help }}</p>@endif
    {{-- Built by the script, so a page where the script failed can never wipe the saved photos. --}}
    <template x-if="true"><input type="hidden" name="{{ $name }}_present" value="1"></template>
    <ol class="space-y-3">
        <template x-for="(row, i) in rows" :key="row.id">
            <li class="space-y-2 rounded-xl border-2 border-dashed border-slate/30 p-4">
                <img x-show="row.src" :src="row.src" alt="" class="h-32 w-48 rounded-xl object-cover">
                <input type="hidden" :name="'{{ $name }}[' + i + '][image]'" :value="row.image">
                <label class="block text-sm font-semibold"><span x-text="row.image ? 'Replace photo' : 'Choose photo'"></span>
                    <input type="file" :name="'{{ $name }}[' + i + '][file]'" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm"></label>
                <label class="block text-sm font-semibold">Describe the photo (alt text)
                    <input type="text" :name="'{{ $name }}[' + i + '][alt]'" x-model="row.alt" maxlength="200" required class="mt-1 block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 font-normal focus:border-ink focus:outline-none"></label>
                <div class="flex items-center gap-2">
                    <button type="button" class="grid size-11 place-items-center rounded-xl border-2 border-ink/20 disabled:opacity-30" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Move photo ' + (i + 1) + ' up'">&uarr;</button>
                    <button type="button" class="grid size-11 place-items-center rounded-xl border-2 border-ink/20 disabled:opacity-30" :disabled="i === rows.length - 1" @click="move(i, 1)" :aria-label="'Move photo ' + (i + 1) + ' down'">&darr;</button>
                    <button type="button" class="min-h-11 px-2 text-sm font-semibold text-red-800 underline" @click="rows.splice(i, 1)" :aria-label="'Remove photo ' + (i + 1)">Remove</button>
                </div>
            </li>
        </template>
    </ol>
    <button type="button" class="mt-3 min-h-11 rounded-xl border-2 border-dashed border-ink/30 px-4 text-sm font-semibold hover:border-ink" x-show="rows.length < {{ \App\Support\PlaceContent::MAX_GALLERY }}" @click="add()">Add photo</button>
    @foreach($errors->get($name.'*') as $messages)<p class="mt-1 text-sm font-semibold text-red-800">{{ $messages[0] }}</p>@endforeach
</fieldset>
