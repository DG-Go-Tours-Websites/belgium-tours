{{-- The six gallery photos inside the "Gallery" box of Admin > Pages > Homepage. Needs $tiles. --}}
<div class="space-y-4" x-data="{
        tiles: {{ \Illuminate\Support\Js::from($tiles) }},
        move(i, by) { const [t] = this.tiles.splice(i, 1); this.tiles.splice(i + by, 0, t); },
        pick(t, event) { const f = event.target.files[0]; if (f) t.preview = URL.createObjectURL(f); },
    }">
    <h3 class="text-sm font-semibold">Gallery photos: upload, name and order (six)</h3>
    <p class="text-sm text-slate">On a computer they fill the grid left to right: 1, 2, 3 on top, then 4, 5, 6 below. The place name appears when a visitor points at a photo. A name that matches a destination links to its tours. Until you change something here, the gallery follows Destinations.</p>
    <template x-if="true"><input type="hidden" name="gallery_present" value="1"></template>
    @foreach($errors->get('gallery*') as $messages)<p class="text-sm font-semibold text-red-800">{{ $messages[0] }}</p>@endforeach
    <ol class="space-y-3">
        <template x-for="(t, i) in tiles" :key="t.id">
            <li class="flex flex-col gap-4 rounded-xl border-2 border-dashed border-slate/30 p-4 sm:flex-row">
                <img x-show="t.preview" :src="t.preview" alt="" class="h-28 w-48 shrink-0 rounded-xl object-cover">
                <div class="min-w-0 flex-1 space-y-2">
                    <p class="text-sm font-semibold" x-text="'Gallery photo ' + (i + 1)"></p>
                    <input type="hidden" :name="'gallery[' + i + '][image]'" :value="t.image">
                    <label class="block text-sm"><span class="mb-1 block font-semibold">Upload photo</span>
                        <input type="file" :name="'gallery[' + i + '][file]'" accept="image/jpeg,image/png,image/webp" class="block text-sm" @change="pick(t, $event)"></label>
                    <label class="block text-sm font-semibold">Place name
                        <input type="text" :name="'gallery[' + i + '][name]'" x-model="t.name" maxlength="60" required class="mt-1 block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 font-normal focus:border-ink focus:outline-none"></label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="min-h-11 rounded-xl border-2 border-ink/20 px-3 text-sm font-semibold disabled:opacity-30" :disabled="i === 0" @click="move(i, -1)" :aria-label="'Move gallery photo ' + (i + 1) + ' earlier'">&uarr; Move up</button>
                        <button type="button" class="min-h-11 rounded-xl border-2 border-ink/20 px-3 text-sm font-semibold disabled:opacity-30" :disabled="i === tiles.length - 1" @click="move(i, 1)" :aria-label="'Move gallery photo ' + (i + 1) + ' later'">&darr; Move down</button>
                    </div>
                </div>
            </li>
        </template>
    </ol>
</div>
