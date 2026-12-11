<?php

namespace App\Services\History;

use App\Models\Destination;
use App\Models\Experience;
use App\Models\Package;
use App\Models\TourType;
use App\Models\TravelStyle;
use Illuminate\Support\Str;

/** Turns stored values into plain text for the History screens (always printed escaped). */
class HistoryPresenter
{
    private const LINKS = [
        'tour_type_id' => [TourType::class, 'name'], 'destination_id' => [Destination::class, 'name'],
        'experience_ids' => [Experience::class, 'name'], 'travel_style_ids' => [TravelStyle::class, 'name'], 'package_ids' => [Package::class, 'title'],
    ];

    private array $names = [];

    public function label(string $type, string $field): string
    {
        return History::resource($type)?->label($field) ?? Str::headline($field);
    }

    public function text(string $field, mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return 'Empty';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (isset(self::LINKS[$field])) {
            return implode("\n", array_map(fn ($id) => $this->name($field, (int) $id), (array) $value));
        }
        if (! is_array($value)) {
            return (string) $value;
        }

        return collect($value)->map(fn ($row) => is_array($row)
            ? collect($row)->except('id')->filter(fn ($v) => $v !== null && $v !== '' && $v !== [])
                ->map(fn ($v, $k) => Str::headline($k).': '.(is_bool($v) ? ($v ? 'Yes' : 'No') : (is_array($v) ? implode(', ', $v) : $v)))->implode("\n")
            : (string) $row)->implode(is_array(reset($value)) ? "\n\n" : "\n");
    }

    public function short(string $field, mixed $value): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->text($field, $value)))), 80);
    }

    private function name(string $field, int $id): string
    {
        [$model, $column] = self::LINKS[$field];
        $this->names[$model] ??= (in_array(\App\Models\Concerns\Trashable::class, class_uses_recursive($model), true) ? $model::withTrashed() : $model::query())->pluck($column, 'id')->all();

        return $this->names[$model][$id] ?? "Deleted item #$id";
    }
}
