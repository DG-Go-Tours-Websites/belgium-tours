@props(['name', 'label', 'value' => [], 'help' => null])
{{-- A list of short lines: add, edit, move up or down, remove. Posts name[] in the order shown. --}}
@php
    // After a failed save keep what was typed (the marker says the list was on that form, even if emptied).
    $items = array_values((array) (old($name.'_present') ? old($name, []) : ($value ?? [])));
@endphp
<fieldset x-data="{
    items: {{ \Illuminate\Support\Js::from($items) }}.map((text, id) => ({ id, text })),
    next: {{ count($items) }},
    add(at = this.items.length) { const id = this.next++; this.items.splice(at, 0, { id, text: '' }); this.$nextTick(() => document.getElementById(@js($name.'-') + id)?.focus()); },
    move(i, by) { const [item] = this.items.splice(i, 1); this.items.splice(i + by, 0, item); },
}">
    <legend class="mb-1 text-sm font-semibold">{{ $label }}</legend>
    @if($help)<p class="mb-2 text-sm text-slate">{{ $help }}</p>@endif
    {{-- Built by the script, so a page where the script failed can never wipe the saved list. --}}
    <template x-if="true"><input type="hidden" name="{{ $name }}_present" value="1"></template>
    <ol class="space-y-2">
        <template x-for="(item, i) in items" :key="item.id">
            <li class="flex items-center gap-2">
                <input :id="@js($name.'-') + item.id" name="{{ $name }}[]" x-model="item.text" maxlength="200" :aria-label="'{{ $label }} item ' + (i + 1)" @keydown.enter.prevent="add(i + 1)"
                       class="block min-h-11 w-full min-w-0 rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none">
                <button type="button" class="grid size-11 shrink-0 place-items-center rounded-xl border-2 border-ink/20 disabled:opacity-30" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Move item ' + (i + 1) + ' up'">&uarr;</button>
                <button type="button" class="grid size-11 shrink-0 place-items-center rounded-xl border-2 border-ink/20 disabled:opacity-30" :disabled="i === items.length - 1" @click="move(i, 1)" :aria-label="'Move item ' + (i + 1) + ' down'">&darr;</button>
                <button type="button" class="min-h-11 shrink-0 px-2 text-sm font-semibold text-red-800 underline" @click="items.splice(i, 1)" :aria-label="'Remove item ' + (i + 1)">Remove</button>
            </li>
        </template>
    </ol>
    <button type="button" class="mt-3 min-h-11 rounded-xl border-2 border-dashed border-ink/30 px-4 text-sm font-semibold hover:border-ink" x-show="items.length < 20" @click="add()">Add item</button>
    @error($name.'.*')<p class="mt-1 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror
    @error($name)<p class="mt-1 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror
</fieldset>
