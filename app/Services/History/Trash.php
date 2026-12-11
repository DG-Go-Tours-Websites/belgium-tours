<?php

namespace App\Services\History;

use App\Services\ImageService;

/** Deleted items waiting in Trash. Enquiries are never in here. */
class Trash
{
    public const KEEP_DAYS = 60;

    /** @return \Illuminate\Support\Collection<int, array{resource: ModelResource, record: \Illuminate\Database\Eloquent\Model}> */
    public static function items(): \Illuminate\Support\Collection
    {
        return collect(History::resources())->filter->trashable->flatMap(
            fn (ModelResource $r) => $r->model::onlyTrashed()->get()->map(fn ($record) => ['resource' => $r, 'record' => $record])
        )->sortByDesc(fn ($i) => $i['record']->deleted_at)->values();
    }

    public function purge(ModelResource $resource, $record): void
    {
        app(History::class)->track($resource->type, $record, function () use ($resource, $record) {
            $resource->type === 'media' ? app(ImageService::class)->delete($record) : $record->forceDelete();
        }, 'purged');
    }

    /** Permanently delete everything that has been in Trash for more than KEEP_DAYS days. */
    public function purgeExpired(): int
    {
        $old = self::items()->filter(fn ($i) => $i['record']->deleted_at->lt(now()->subDays(self::KEEP_DAYS)));
        $old->each(fn ($i) => $this->purge($i['resource'], $i['record']));

        return $old->count();
    }
}
