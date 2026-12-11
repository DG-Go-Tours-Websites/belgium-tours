<?php

namespace App\Services\History;

use App\Models\AdminUser;
use App\Models\HistoryEntry;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The admin history. Every change made in the admin goes through track(), which snapshots the item before and after
 * in the SAME database transaction as the change. Secrets are compared but never stored.
 */
class History
{
    public const HIDDEN = '(value hidden)';

    /** @return array<string, resource> */
    public static function resources(): array
    {
        return collect([
            new PackageResource,
            ContentResource::make('tour_type', 'Tour types', 'Tour type', \App\Http\Controllers\Admin\TourTypeController::class),
            ContentResource::make('region', 'Regions', 'Region', \App\Http\Controllers\Admin\DestinationController::class),
            ContentResource::make('destination', 'Destinations', 'Destination', \App\Http\Controllers\Admin\ExperienceController::class),
            ContentResource::make('travel_style', 'Travel styles', 'Travel style', \App\Http\Controllers\Admin\TravelStyleController::class),
            ContentResource::make('faq', 'FAQs', 'FAQ', \App\Http\Controllers\Admin\FaqController::class),
            ContentResource::make('testimonial', 'Testimonials', 'Testimonial', \App\Http\Controllers\Admin\TestimonialController::class),
            ContentResource::make('post', 'Journal', 'Article', \App\Http\Controllers\Admin\PostController::class),
            ContentResource::make('team_member', 'Team', 'Team member', \App\Http\Controllers\Admin\TeamMemberController::class),
            new QuizStepResource,
            new PageResource,
            new SnippetResource,
            new MediaResource,
            new SettingsResource,
            new AdminUserResource,
            new EnquiryResource,
        ])->keyBy(fn (Resource $r) => $r->type)->all();
    }

    public static function resource(string $type): ?Resource
    {
        return self::resources()[$type] ?? null;
    }

    /**
     * Run a change and record it. $record is the item before the change (null when it is being created, in which case
     * $change must return the new item). Nothing is written when nothing changed.
     */
    public function track(string $type, mixed $record, Closure $change, ?string $action = null, ?int $restoredFrom = null): mixed
    {
        $resource = self::resource($type);

        try {
            return DB::transaction(function () use ($resource, $record, $change, $action, $restoredFrom) {
                $record = $record !== null && $resource->exists($record) ? $resource->fresh($record) : null;
                $before = $record !== null ? $resource->snapshot($record) : null;
                $title = $record !== null ? $resource->title($record) : null;
                $id = $record !== null ? $resource->id($record) : null;

                $result = $change();

                $current = in_array($action, ['deleted', 'purged'], true) ? null : $resource->fresh($record ?? $result);
                $after = $current !== null ? $resource->snapshot($current) : null;

                $changed = [];
                if ($before !== null && $after !== null) {
                    $changed = array_values(array_filter(array_keys($before + $after), fn ($f) => json_encode($before[$f] ?? null) !== json_encode($after[$f] ?? null)));
                    if ($changed === []) {
                        return $result;
                    }
                }

                $this->write([
                    'action' => $action ?? ($before === null ? 'created' : 'updated'),
                    'type' => $resource->type,
                    'area' => $resource->area,
                    'item_id' => $current !== null ? $resource->id($current) : $id,
                    'item_label' => mb_substr((string) ($current !== null ? $resource->title($current) : $title), 0, 255),
                    'before' => $this->redact($resource, $before),
                    'after' => $this->redact($resource, $after),
                    'changed' => $changed,
                    'restored_from_id' => $restoredFrom,
                ]);

                return $result;
            });
        } finally {
            Cache::forget('settings.all'); // a rolled-back save must not leave its values in the settings cache
        }
    }

    /** Something done that has no versions to compare, e.g. lifting an IP block. */
    public function event(string $area, string $label): void
    {
        $this->write(['action' => 'updated', 'type' => 'event', 'area' => $area, 'item_label' => $label]);
    }

    public function login(AdminUser $user): void
    {
        $this->write(['action' => 'login', 'type' => 'session', 'area' => 'Sign-in', 'item_label' => 'Logged in'], $user);
    }

    private function redact(Resource $resource, ?array $snapshot): ?array
    {
        if ($snapshot === null) {
            return null;
        }
        foreach ($resource->secrets() as $field) {
            if (array_key_exists($field, $snapshot)) {
                $snapshot[$field] = filled($snapshot[$field]) ? self::HIDDEN : null;
            }
        }

        return $snapshot;
    }

    private function write(array $data, ?AdminUser $actor = null): void
    {
        $actor ??= auth()->user();
        HistoryEntry::create($data + [
            'admin_id' => $actor?->id,
            'admin_name' => $actor?->name ?? 'System',
            'admin_role' => $actor?->role,
            'ip' => $actor ? request()->ip() : null,
            'created_at' => now(),
        ]);
    }
}
