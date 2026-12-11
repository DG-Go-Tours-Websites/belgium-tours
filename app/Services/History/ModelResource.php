<?php

namespace App\Services\History;

use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Validation\ValidationException;

/** A resource stored in one model, with Trash and URL names handled in one place. */
abstract class ModelResource extends Resource
{
    /** @var class-string<Model> */
    public string $model;

    protected string $titleColumn = 'name';

    public function __construct()
    {
        $this->trashable = in_array(Trashable::class, class_uses_recursive($this->model), true);
    }

    /** The model's own fields, without Trash and URL name handling. */
    abstract protected function values(Model $record): array;

    /** Validate, sanitise and save $data; $chosen are the fields being restored. */
    abstract protected function apply(Model $record, array $data, array $chosen): void;

    public function find(?string $id): ?Model
    {
        if ($id === null) {
            return null;
        }

        return $this->trashable ? $this->model::withTrashed()->find($id) : $this->model::find($id);
    }

    public function id(mixed $record): string
    {
        return (string) $record->getKey();
    }

    public function title(mixed $record): string
    {
        return (string) ($record->{$this->titleColumn} ?: $this->typeLabel.' #'.$record->getKey());
    }

    public function snapshot(mixed $record): array
    {
        $values = $this->values($record);
        if ($this->trashable) {
            if ($column = $record->slugColumn()) {
                $values[$column] = $record->liveSlug();
            }
            $values['_trashed'] = $record->trashed();
        }

        return $values;
    }

    public function restore(mixed $record, array $version, array $fields, array $input): void
    {
        $this->usable($version);
        $chosen = array_values(array_filter($fields, fn ($f) => array_key_exists($f, $version) && ! in_array($f, $this->fixed(), true)));
        $data = array_merge($this->snapshot($record), array_intersect_key($version, array_flip($chosen)));

        $column = $this->trashable ? $record->slugColumn() : null;
        if ($column) {
            if (filled($input['slug'] ?? null)) {
                $data[$column] = (string) $input['slug'];
                $chosen[] = $column;
            }
            $data[$column] = $this->freeSlug($record, $column, (string) ($data[$column] ?? ''));
        }
        if ($this->trashable && $record->trashed()) {
            $record->untrash($column ? $data[$column] : null);
        }

        $this->apply($record, $data, $chosen);
    }

    /** Never take someone else's URL name: ask for a new one. */
    protected function freeSlug(Model $record, string $column, string $wanted): string
    {
        if ($column === 'key') { // the internal name of a quiz step is never shown, so just pick the next free one
            $slug = $wanted;
            for ($i = 2; $this->model::where($column, $slug)->whereKeyNot($record->getKey())->exists(); $i++) {
                $slug = $wanted.'_'.$i;
            }

            return $slug;
        }
        if (! preg_match('/^[\pL\pM\pN_-]{1,160}$/u', $wanted)) {
            throw ValidationException::withMessages(['slug' => 'Enter a URL name using only letters, numbers, dashes and underscores.']);
        }
        if ($this->slugTaken($record, $wanted)) {
            throw ValidationException::withMessages(['slug' => "The URL name \"$wanted\" is already used by another item. Enter a new one."]);
        }

        return $wanted;
    }

    public function slugTaken(Model $record, string $slug): bool
    {
        return $this->model::where($record->slugColumn(), $slug)->whereKeyNot($record->getKey())->exists();
    }

    /** Split linked ids into the ones that can still be linked and a warning for the rest. */
    protected function checkLinks(array &$version, string $field, string $model, string $what): array
    {
        if (empty($version[$field])) {
            return [];
        }
        $live = $model::whereKey($version[$field])->pluck('id')->all();
        $kept = array_values(array_intersect($version[$field], $live));
        $missing = count($version[$field]) - count($kept);
        $version[$field] = $kept;

        return $missing ? [$field => "$missing linked $what no longer exist or are in Trash, and will be left out."] : [];
    }

    /** Ids to sync: the chosen live ones, plus links to trashed items (they come back with the item). */
    public static function keepTrashedLinks(BelongsToMany $relation, array $ids): array
    {
        $hidden = (clone $relation)->onlyTrashed()->pluck($relation->getRelated()->getQualifiedKeyName())->all();

        return array_values(array_unique(array_map('intval', array_merge($ids, $hidden))));
    }
}
