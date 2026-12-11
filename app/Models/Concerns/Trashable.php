<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Soft delete for versioned content. A trashed record gives up its URL name (kept in trashed_slug) so a new item can use it;
 * bringing it back asks for another one if it has been taken. Use trash() and untrash(), not delete() and restore().
 */
trait Trashable
{
    use SoftDeletes;

    public function slugColumn(): ?string
    {
        return in_array('slug', $this->getFillable(), true) ? 'slug' : null;
    }

    /** The URL name the record has, or had before it went to Trash. */
    public function liveSlug(): ?string
    {
        $column = $this->slugColumn();

        return $column ? (string) ($this->trashed() ? $this->trashed_slug : $this->{$column}) : null;
    }

    public function trash(): void
    {
        if ($column = $this->slugColumn()) {
            $this->forceFill(['trashed_slug' => $this->{$column}, $column => '-trashed-'.$this->getKey()])->save();
        }
        $this->delete();
    }

    public function untrash(?string $slug = null): void
    {
        if ($column = $this->slugColumn()) {
            $this->forceFill([$column => $slug ?: $this->trashed_slug, 'trashed_slug' => null]);
        }
        $this->{$this->getDeletedAtColumn()} = null;
        $this->save();
    }
}
