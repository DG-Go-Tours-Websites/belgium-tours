@props(['name', 'label', 'value' => [], 'help' => null])
{{-- Questions and answers: add, edit, move up or down, remove. Posts name[i][question] / name[i][answer] in the order shown. The hidden marker is built by the script, so a page where the script failed can never wipe the saved list. --}}
@php
    $rows = array_values(array_map(fn ($r) => ['question' => (string) ($r['question'] ?? ''), 'answer' => (string) ($r['answer'] ?? '')], (array) (old($name.'_present') ? old($name, []) : ($value ?? []))));
@endphp
<fieldset x-data="{
    rows: {{ \Illuminate\Support\Js::from($rows) }}.map((r, id) => ({ id, ...r })),
    next: {{ count($rows) }},
    add() { this.rows.push({ id: this.next++, question: '', answer: '' }); this.$nextTick(() => document.getElementById(@js($name.'-q-') + (this.next - 1))?.focus()); },
    move(i, by) { const [row] = this.rows.splice(i, 1); this.rows.splice(i + by, 0, row); },
}">
    <legend class="mb-1 text-sm font-semibold">{{ $label }}</legend>
    @if($help)<p class="mb-2 text-sm text-slate">{{ $help }}</p>@endif
    <template x-if="true"><input type="hidden" name="{{ $name }}_present" value="1"></template>
    <ol class="space-y-3">
        <template x-for="(row, i) in rows" :key="row.id">
            <li class="space-y-2 rounded-xl border-2 border-slate/20 p-3">
                <label class="block text-sm font-semibold">Question <span x-text="i + 1"></span>
                    <input :id="@js($name.'-q-') + row.id" :name="`{{ $name }}[${i}][question]`" x-model="row.question" maxlength="255" class="mt-1 block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none">
                </label>
                <label class="block text-sm font-semibold">Answer
                    <textarea :name="`{{ $name }}[${i}][answer]`" x-model="row.answer" rows="3" maxlength="2000" class="mt-1 block w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none"></textarea>
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="min-h-11 rounded-xl border-2 border-ink/20 px-3 text-sm font-semibold disabled:opacity-30" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Move question ' + (i + 1) + ' up'">&uarr; Up</button>
                    <button type="button" class="min-h-11 rounded-xl border-2 border-ink/20 px-3 text-sm font-semibold disabled:opacity-30" :disabled="i === rows.length - 1" @click="move(i, 1)" :aria-label="'Move question ' + (i + 1) + ' down'">&darr; Down</button>
                    <button type="button" class="min-h-11 px-2 text-sm font-semibold text-red-800 underline" @click="rows.splice(i, 1)" :aria-label="'Remove question ' + (i + 1)">Remove question</button>
                </div>
            </li>
        </template>
    </ol>
    <button type="button" class="mt-3 min-h-11 rounded-xl border-2 border-dashed border-ink/30 px-4 text-sm font-semibold hover:border-ink" x-show="rows.length < 20" @click="add()">Add a question</button>
    @error($name.'.*')<p class="mt-1 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror
    @error($name)<p class="mt-1 text-sm font-semibold text-red-800">{{ $message }}</p>@enderror
</fieldset>
