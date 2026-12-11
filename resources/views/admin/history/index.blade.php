@extends('layouts.admin')
@section('title', 'History')
@section('heading', 'History')

@section('content')
@php
    $field = 'block min-h-11 w-full rounded-xl border-2 border-slate/30 bg-white px-3 py-2 focus:border-ink focus:outline-none';
    $pill = ['created' => 'bg-sky text-ink', 'updated' => 'bg-sky text-ink', 'restored' => 'bg-green-100 text-green-900', 'deleted' => 'bg-red-100 text-red-900', 'purged' => 'bg-red-100 text-red-900', 'login' => 'bg-slate/10 text-slate'];
@endphp
<p class="mb-4 max-w-3xl text-slate">Everything done in the admin: who added, changed, deleted or restored something, and when. Passwords, keys and tokens are never stored. Entries cannot be edited or deleted. Changes made before version history was added are not listed.</p>

<form method="GET" action="{{ route('admin.history.index') }}" class="mb-5 grid gap-3 rounded-2xl bg-paper p-4 shadow-card sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 xl:items-end">
    <label class="block text-sm font-semibold">Who
        <select name="who" class="{{ $field }} mt-1 font-normal"><option value="">Everyone</option>@foreach($people as $id => $name)<option value="{{ $id }}" @selected((string) request('who') === (string) $id)>{{ $name }}</option>@endforeach</select></label>
    <label class="block text-sm font-semibold">What
        <select name="action" class="{{ $field }} mt-1 font-normal"><option value="">Any action</option>@foreach(\App\Models\HistoryEntry::ACTIONS as $value => $label)<option value="{{ $value }}" @selected(request('action') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label class="block text-sm font-semibold">Area
        <select name="area" class="{{ $field }} mt-1 font-normal"><option value="">All areas</option>@foreach($areas as $area)<option @selected(request('area') === $area)>{{ $area }}</option>@endforeach</select></label>
    <label class="block text-sm font-semibold">From<input type="date" name="from" value="{{ request('from') }}" class="{{ $field }} mt-1 font-normal"></label>
    <label class="block text-sm font-semibold">To<input type="date" name="to" value="{{ request('to') }}" class="{{ $field }} mt-1 font-normal"></label>
    <label class="block text-sm font-semibold">Search<input type="search" name="q" value="{{ request('q') }}" placeholder="Name or title" class="{{ $field }} mt-1 font-normal"></label>
    <x-button type="submit">Filter</x-button>
</form>

<div class="rounded-2xl bg-paper shadow-card">
    <h2 class="border-b border-ink/10 p-4 text-xl">{{ $entries->total() }} {{ Str::plural('entry', $entries->total()) }}</h2>
    <div class="overflow-x-auto">
    <table class="w-full min-w-[52rem] text-left align-top">
        <thead class="border-b border-ink/10 text-sm text-slate"><tr><th class="p-3">When (UTC)</th><th class="p-3">Who</th><th class="p-3">Action</th><th class="p-3">Item</th><th class="w-2/5 p-3">What changed</th></tr></thead>
        <tbody class="divide-y divide-ink/10">
        @forelse($entries as $e)
            @php
                $resource = \App\Services\History\History::resource($e->type);
                $count = count($e->changed ?? []);
                $canRestore = $resource?->restorable && ($e->before || $e->after);
            @endphp
            <tr class="align-top">
                <td class="p-3 whitespace-nowrap">{{ $e->created_at->utc()->format('j M Y') }}<span class="block text-sm text-slate">{{ $e->created_at->utc()->format('H:i:s') }}</span></td>
                <td class="p-3"><span class="font-semibold">{{ $e->admin_name }}</span><span class="block text-sm text-slate">{{ \App\Models\AdminUser::ROLES[$e->admin_role] ?? '' }}</span></td>
                <td class="p-3"><span class="inline-block rounded-full px-3 py-1 text-sm font-semibold whitespace-nowrap {{ $pill[$e->action] ?? 'bg-sky' }}">{{ \App\Models\HistoryEntry::ACTIONS[$e->action] ?? $e->action }}</span></td>
                <td class="p-3">
                    <span class="block text-sm text-slate">{{ $resource?->typeLabel ?? $e->area }}</span>
                    <span class="font-semibold break-words">{{ $e->item_label }}</span>
                    @if($e->type === 'session' && $e->ip)<span class="block text-sm text-slate">IP {{ $e->ip }}</span>@endif
                </td>
                <td class="p-3">
                    @if($count)
                        <details>
                            <summary class="cursor-pointer font-semibold">{{ $count }} {{ Str::plural('change', $count) }}</summary>
                            <dl class="mt-2 space-y-2 text-sm">
                                @foreach($e->changed as $name)
                                    <div>
                                        <dt class="font-semibold">{{ $present->label($e->type, $name) }}</dt>
                                        <dd class="break-words text-slate">
                                            @if(in_array($name, $resource?->secrets() ?? [], true))
                                                changed (value hidden)
                                            @elseif($name === '_trashed')
                                                {{ ($e->after[$name] ?? false) ? 'Moved to Trash' : 'Taken out of Trash' }}
                                            @else
                                                {{ $present->short($name, $e->before[$name] ?? null) }} <span aria-label="changed to">&rarr;</span> {{ $present->short($name, $e->after[$name] ?? null) }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </details>
                    @elseif(! $canRestore)
                        <span class="text-slate">&mdash;</span>
                    @endif
                    @if($canRestore && auth()->user()->isAdmin())
                        <a href="{{ route('admin.history.show', $e) }}" class="mt-2 inline-flex min-h-11 items-center rounded-full border-2 border-ink/20 px-4 text-sm font-semibold hover:border-ink">Restore this version</a>
                    @elseif($canRestore && ! $count)
                        <span class="text-slate">&mdash;</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="p-6 text-center text-slate">Nothing matches. Changes made from now on are listed here.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
<div class="mt-4">{{ $entries->links() }}</div>
@endsection
