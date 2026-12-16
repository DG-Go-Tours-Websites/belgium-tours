<?php

namespace App\Services\History;

use App\Http\Controllers\Admin\CrudController;
use App\Models\Package;
use App\Support\Html;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

/** Every simple list/edit screen (CrudController): its field list and rules are reused, so restore validates like a save. */
class ContentResource extends ModelResource
{
    protected function __construct(private CrudController $screen)
    {
        $this->model = $screen->modelClass();
        parent::__construct();
    }

    public static function make(string $type, string $area, string $label, string $controller): self
    {
        $resource = new self(app($controller));
        $resource->type = $type;
        $resource->area = $area;
        $resource->typeLabel = $label;
        $resource->titleColumn = match ($type) {
            'faq' => 'question', 'post' => 'title', default => 'name'
        };

        return $resource;
    }

    private function fields(?string $type = null): array
    {
        $fields = $this->screen->screenConfig()['fields'];

        return $type === null ? $fields : array_values(array_filter($fields, fn ($f) => $f['type'] === $type));
    }

    protected function labels(): array
    {
        $labels = [];
        foreach ($this->fields() as $f) {
            $labels[$f['name']] = $f['history_label'] ?? preg_replace('/\s*\(.*$/', '', $f['label']);
            if ($f['type'] === 'image') {
                $labels[$f['alt']] = $f['name'] === 'image' ? 'Photo description' : $labels[$f['name']].' description';
            }
        }

        return $labels;
    }

    protected function values(Model $record): array
    {
        $values = [];
        foreach ($this->fields() as $f) {
            $name = $f['name'];
            if ($f['type'] === 'relation') {
                $relation = $record->{$f['relation']}();
                $values[$name] = $relation->pluck($relation->getRelated()->getQualifiedKeyName())->sort()->values()->all();

                continue;
            }
            $value = $record->{$name};
            $values[$name] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
            if ($f['type'] === 'image') {
                $values[$f['alt']] = $record->{$f['alt']};
            }
        }

        return $values;
    }

    public function usable(array &$version): array
    {
        $warnings = $this->checkImages($version, array_column($this->fields('image'), 'name'));
        foreach ($this->fields('gallery') as $f) {
            $photos = (array) ($version[$f['name']] ?? []);
            $kept = array_values(array_filter($photos, fn ($p) => self::imageExists($p['image'])));
            if ($missing = count($photos) - count($kept)) {
                $warnings[$f['name']] = "$missing gallery photo(s) no longer exist and will be left out.";
                $version[$f['name']] = $kept;
            }
        }
        foreach ($this->fields('relation') as $f) {
            $warnings += $this->checkLinks($version, $f['name'], Package::class, 'tour(s)');
        }

        return $warnings;
    }

    protected function apply(Model $record, array $data, array $chosen): void
    {
        $images = array_column($this->fields('image'), 'name');
        $skip = $images;
        foreach (array_column($this->fields('gallery'), 'name') as $gallery) {
            array_push($skip, $gallery, "$gallery.*.file", "$gallery.*.image", "$gallery.*.alt");
        }
        $valid = Validator::make($data, Arr::except($this->screen->screenRules($record), $skip))->validate();

        foreach ($this->fields() as $f) {
            $name = $f['name'];
            if ($f['type'] === 'image') {
                $valid[$name] = $data[$name] ?? null;
                $valid[$f['alt']] = $data[$f['alt']] ?? null;
            } elseif ($f['type'] === 'gallery') {
                $valid[$name] = ($data[$name] ?? null) ?: null;
            } elseif ($f['type'] === 'rich') {
                $valid[$name] = Html::clean($data[$name] ?? null);
            } elseif ($f['type'] === 'checkbox') {
                $valid[$name] = (bool) ($data[$name] ?? false);
            }
        }
        $record->fill(Arr::except($valid, array_column($this->fields('relation'), 'name')))->save();

        foreach ($this->fields('relation') as $f) {
            if (in_array($f['name'], $chosen, true)) {
                $record->{$f['relation']}()->sync(self::keepTrashedLinks($record->{$f['relation']}(), $data[$f['name']] ?? []));
            }
        }
    }
}
