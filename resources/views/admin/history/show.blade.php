@extends('layouts.admin')
@section('title', 'Restore this version')
@section('heading', 'Restore this version')

@section('content')
@php $action = \App\Models\HistoryEntry::ACTIONS[$entry->action] ?? $entry->action; @endphp
<p class="mb-4"><a href="{{ route('admin.history.index') }}" class="font-semibold underline">Back to History</a></p>

<div class="mb-5 rounded-2xl bg-paper p-5 shadow-card">
    <h2 class="text-xl break-words">{{ $entry->item_label }}</h2>
    <p class="mt-1 text-slate">{{ $action }} by {{ $entry->admin_name }} on {{ $entry->created_at->utc()->format('j M Y, H:i') }} UTC.</p>
</div>

@if($gone)
    <div role="alert" class="rounded-2xl border-2 border-amber bg-paper p-5">This item was deleted permanently, so it cannot be restored. The entry stays in the history.</div>
@else
    @if($entry->before && $entry->after)
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Which version">
            @foreach(['before' => 'As it was before this change', 'after' => 'As it was after this change'] as $value => $label)
                <a href="{{ route('admin.history.show', [$entry, 'version' => $value]) }}" @if($which === $value) aria-current="true" @endif
                   class="inline-flex min-h-11 items-center rounded-full border-2 px-4 font-semibold {{ $which === $value ? 'border-ink bg-sky' : 'border-ink/20' }}">{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    @if($trashed || $warnings || $secretsChanged)
        <div role="alert" class="mb-4 space-y-1 rounded-2xl border-2 border-amber bg-paper p-4">
            @if($trashed)<p class="font-semibold">This item is in Trash. Restoring also brings it back.</p>@endif
            @foreach($warnings as $field => $warning)<p><strong>{{ $resource->label($field) }}:</strong> {{ $warning }}</p>@endforeach
            @foreach($secretsChanged as $field)<p><strong>{{ $resource->label($field) }}:</strong> changed (value hidden). It is never stored, so it cannot be restored. Enter it again on its own screen if needed.</p>@endforeach
        </div>
    @endif

    @if($fields === [] && ! $trashed)
        <p class="rounded-2xl bg-paper p-5 shadow-card">The current item already matches this version, so there is nothing to restore.</p>
    @else
        <form method="POST" action="{{ route('admin.history.restore', $entry) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="version" value="{{ $which }}">

            @if($fields !== [])
                <div class="divide-y divide-ink/10 rounded-2xl bg-paper shadow-card">
                    @foreach($fields as $name => $values)
                        <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_2fr_2fr]">
                            <label class="flex min-h-11 items-start gap-2 font-semibold sm:col-span-2 lg:col-span-1">
                                <input type="checkbox" name="fields[]" value="{{ $name }}" class="mt-1 size-5 shrink-0 accent-ink" @checked($values['usable']) @disabled(! $values['usable'])>
                                <span>{{ $resource->label($name) }}</span>
                            </label>
                            @foreach(['now' => 'Now', 'then' => 'This version'] as $side => $heading)
                                <div class="min-w-0">
                                    <p class="mb-1 text-sm font-semibold text-slate">{{ $heading }}</p>
                                    @if(in_array($name, ['hero_image', 'intro_image', 'image', 'photo', 'content.hero_image', 'logo', 'favicon'], true) && $values[$side] && \App\Services\History\Resource::imageExists($values[$side]))
                                        <img src="{{ asset(preg_match('/\.\w+$/', $values[$side]) ? $values[$side] : $values[$side].'-480.webp') }}" alt="" class="mb-2 h-24 w-36 rounded-xl object-cover">
                                    @endif
                                    <div class="max-h-60 overflow-y-auto rounded-xl border border-ink/10 p-3 break-words whitespace-pre-line {{ $side === 'then' ? 'bg-sky font-semibold' : '' }}">{{ $present->text($name, $values[$side]) }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endif

            @if($slugTaken !== null || $errors->has('slug'))
                <div class="rounded-2xl bg-paper p-5 shadow-card">
                    <label for="slug" class="mb-1 block font-semibold">New URL name</label>
                    <p class="mb-2 text-sm text-slate">Another item already uses {{ $slugTaken ? '"'.$slugTaken.'"' : 'that URL name' }}. Enter a different one (letters, numbers and dashes).</p>
                    <input id="slug" name="slug" required value="{{ old('slug', $slugTaken ? $slugTaken.'-2' : '') }}" class="block min-h-11 w-full max-w-md rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none">
                </div>
            @endif

            <div class="space-y-3 rounded-2xl bg-paper p-5 shadow-card">
                @if($needsPassword)@include('admin.partials.confirm-password', ['id' => 'pw-restore'])@endif
                <label class="flex min-h-11 items-start gap-2 font-semibold"><input type="checkbox" name="confirm" value="1" required class="mt-1 size-5 accent-ink"> <span>Yes, replace the ticked fields with this version. This is recorded in the history and can be undone.</span></label>
                <div class="flex flex-wrap gap-3"><x-button type="submit">Restore selected fields</x-button><x-button :href="route('admin.history.index')" variant="outline">Cancel</x-button></div>
            </div>
        </form>
    @endif
@endif
@endsection
