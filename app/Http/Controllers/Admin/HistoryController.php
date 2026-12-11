<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HistoryEntry;
use App\Services\History\History;
use App\Services\History\HistoryPresenter;
use Illuminate\Http\Request;

/** Admin > History: everything done in the admin, and "Restore this version". There is no edit or delete here. */
class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'who' => ['nullable', 'integer'], 'action' => ['nullable', 'string', 'max:12'], 'area' => ['nullable', 'string', 'max:40'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'], 'q' => ['nullable', 'string', 'max:100'],
        ]);

        $entries = HistoryEntry::query()
            ->when($filters['who'] ?? null, fn ($q, $v) => $q->where('admin_id', $v))
            ->when($filters['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($filters['area'] ?? null, fn ($q, $v) => $q->where('area', $v))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('item_label', 'like', '%'.addcslashes($v, '%_\\').'%'))
            ->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.history.index', [
            'entries' => $entries,
            'people' => HistoryEntry::whereNotNull('admin_id')->orderBy('id')->get(['admin_id', 'admin_name'])->pluck('admin_name', 'admin_id')->sort(),
            'areas' => HistoryEntry::query()->distinct()->orderBy('area')->pluck('area'),
            'present' => new HistoryPresenter,
        ]);
    }

    /** The side-by-side comparison, and the confirmation step before anything is restored. */
    public function show(Request $request, HistoryEntry $entry)
    {
        [$resource, $record] = $this->target($entry);
        $which = $this->which($request, $entry);
        $version = $entry->{$which};

        if ($record === null) {
            return view('admin.history.show', ['entry' => $entry, 'gone' => true]);
        }

        $usable = $version;
        $warnings = $resource->usable($usable);
        $current = $resource->snapshot($record);
        $fields = [];
        foreach ($version as $field => $value) {
            if (in_array($field, $resource->fixed(), true) || in_array($field, $resource->secrets(), true)) {
                continue;
            }
            if (json_encode($value) !== json_encode($current[$field] ?? null)) {
                $fields[$field] = ['then' => $value, 'now' => $current[$field] ?? null, 'usable' => array_key_exists($field, $usable)];
            }
        }

        $slugTaken = null;
        if ($resource->trashable && $record->slugColumn() === 'slug') {
            $wanted = (string) ($version['slug'] ?? $current['slug']);
            if ((isset($fields['slug']) || $record->trashed()) && $resource->slugTaken($record, $wanted)) {
                $slugTaken = $wanted;
            }
        }

        return view('admin.history.show', [
            'entry' => $entry, 'gone' => false, 'resource' => $resource, 'which' => $which, 'fields' => $fields, 'warnings' => $warnings,
            'trashed' => $resource->trashable && $record->trashed(), 'slugTaken' => $slugTaken,
            'needsPassword' => $entry->type === 'settings' && $entry->item_id === 'security',
            'secretsChanged' => array_intersect((array) $entry->changed, $resource->secrets()),
            'present' => new HistoryPresenter,
        ]);
    }

    public function restore(Request $request, HistoryEntry $entry, History $history)
    {
        [$resource, $record] = $this->target($entry);
        abort_if($record === null, 410, 'This item was permanently deleted.');

        $data = $request->validate([
            'confirm' => ['accepted'], 'fields' => ['nullable', 'array'], 'fields.*' => ['string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:160'], 'current_password' => ['nullable', 'string'],
        ], ['confirm.accepted' => 'Tick the confirmation box to restore.']);
        $version = $entry->{$this->which($request, $entry)};
        $fields = $data['fields'] ?? [];

        if ($fields === [] && ! ($resource->trashable && $record->trashed())) {
            return back()->withErrors(['fields' => 'Choose at least one field to restore.']);
        }

        $before = HistoryEntry::max('id');
        $history->track($entry->type, $record, fn () => $resource->restore($record, $version, $fields, $data), 'restored', $entry->id);

        $done = HistoryEntry::max('id') !== $before;

        return redirect()->route('admin.history.index')->with('status', $done
            ? '"'.$entry->item_label.'" restored. The restore is in the history too, so it can be undone.'
            : 'Nothing changed: it already matches that version.');
    }

    private function target(HistoryEntry $entry): array
    {
        $resource = History::resource($entry->type);
        abort_unless($resource?->restorable && ($entry->before || $entry->after), 404);

        return [$resource, $resource->find($entry->item_id)];
    }

    /** "before" or "after" this change. Defaults to undoing the change. */
    private function which(Request $request, HistoryEntry $entry): string
    {
        $which = $request->input('version') === 'after' ? 'after' : 'before';

        return $entry->{$which} ? $which : ($which === 'before' ? 'after' : 'before');
    }
}
