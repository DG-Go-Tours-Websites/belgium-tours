@extends('layouts.admin')
@section('title', 'Trash')
@section('heading', 'Trash')

@section('content')
@php
    $keep = \App\Services\History\Trash::KEEP_DAYS;
    $admin = auth()->user()->isAdmin();
    $input = 'block min-h-11 w-full max-w-xs rounded-xl border-2 border-slate/30 bg-white px-3.5 py-2 focus:border-ink focus:outline-none';
@endphp
<p class="mb-4 max-w-3xl text-slate">Deleted items stay here for {{ $keep }} days and are then removed for good. They are hidden from the website. Enquiries are not kept in Trash.@unless($admin) Only admins can restore or delete permanently.@endunless</p>

<div class="space-y-3">
    @forelse($items as $item)
        @php
            ['resource' => $resource, 'record' => $record] = $item;
            $key = $resource->type.':'.$record->getKey();
            $conflict = session('conflict') === $key;
            $slugTaken = $resource->type !== 'quiz_step' && $record->slugColumn() && $resource->slugTaken($record, (string) $record->liveSlug());
            $left = max(0, $keep - (int) $record->deleted_at->diffInDays(now()));
        @endphp
        <article class="rounded-2xl bg-paper p-4 shadow-card">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate">{{ $resource->typeLabel }}</p>
                    <h2 class="text-lg break-words">{{ $resource->title($record) }}</h2>
                    <p class="text-sm text-slate">Deleted {{ $record->deleted_at->utc()->format('j M Y, H:i') }} UTC. {{ $left ? "Removed for good in $left ".Str::plural('day', $left).'.' : 'Due to be removed.' }}</p>
                </div>
                @if($admin)
                    <form method="POST" action="{{ route('admin.trash.restore', [$resource->type, $record->getKey()]) }}" class="flex flex-wrap items-end gap-2">
                        @csrf
                        @if($slugTaken || $conflict)
                            <label class="block text-sm font-semibold">New URL name ("{{ $record->liveSlug() }}" is taken)
                                <input name="slug" required value="{{ $record->liveSlug() }}-2" class="{{ $input }} mt-1 font-normal"></label>
                        @endif
                        <x-button type="submit">Restore</x-button>
                    </form>
                @endif
            </div>
            @if($admin)
                <details class="mt-2">
                    <summary class="cursor-pointer text-sm font-semibold text-red-800">Delete permanently</summary>
                    <form method="POST" action="{{ route('admin.trash.destroy', [$resource->type, $record->getKey()]) }}" class="mt-3 space-y-3" data-passkey-confirm data-options="{{ route('admin.trash.passkey-options') }}">
                        @csrf @method('DELETE')
                        <p class="text-sm">This cannot be undone.</p>
                        @include('admin.partials.confirm-password', ['id' => 'pw-'.$resource->type.'-'.$record->getKey()])
                        <input type="hidden" name="id"><input type="hidden" name="clientDataJSON"><input type="hidden" name="authenticatorData"><input type="hidden" name="signature">
                        <div class="flex flex-wrap gap-3">
                            <x-button type="submit" variant="outline">Delete permanently</x-button>
                            @if($hasPasskey)<button type="button" data-passkey-button hidden class="min-h-11 rounded-full border-2 border-ink/20 px-4 font-semibold hover:border-ink">Use passkey instead and delete</button>@endif
                        </div>
                        <p data-passkey-error role="alert" class="text-sm font-semibold text-red-800"></p>
                    </form>
                </details>
            @endif
        </article>
    @empty
        <p class="rounded-2xl bg-paper p-6 text-center text-slate shadow-card">Trash is empty.</p>
    @endforelse
</div>
@endsection
