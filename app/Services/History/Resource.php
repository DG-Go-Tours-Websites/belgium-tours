<?php

namespace App\Services\History;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** How one kind of item is snapshotted, described and restored. */
abstract class Resource
{
    public string $type;

    public string $area;      // filter on the History screen

    public string $typeLabel; // "Package", "Tour type", ...

    public bool $restorable = true;

    /** Items of this kind go to Trash when deleted. */
    public bool $trashable = false;

    /** The item, trashed ones included. */
    abstract public function find(?string $id): mixed;

    abstract public function id(mixed $record): string;

    abstract public function title(mixed $record): string;

    /** field => value, plain data only. */
    abstract public function snapshot(mixed $record): array;

    public function exists(mixed $record): bool
    {
        return ! $record instanceof Model || $record->exists;
    }

    public function fresh(mixed $record): mixed
    {
        return $record === null ? null : $this->find($this->id($record));
    }

    /** Fields whose values are never stored. */
    public function secrets(): array
    {
        return [];
    }

    /** Fields that are never offered for restore. */
    public function fixed(): array
    {
        return ['_trashed'];
    }

    public function label(string $field): string
    {
        return match ($field) {
            '_trashed' => 'In Trash',
            'slug' => 'URL name',
            'active' => 'Show on the site',
            'sort' => 'Order',
            default => $this->labels()[$field] ?? Str::headline($field),
        };
    }

    protected function labels(): array
    {
        return [];
    }

    /**
     * What cannot be restored from this version: field => why. Unusable values are taken out of $version
     * (so the current value is kept) instead of breaking the restore.
     *
     * @return array<string, string>
     */
    public function usable(array &$version): array
    {
        return [];
    }

    /** Apply the chosen fields of a version, through the same validation and sanitiser as a normal save. */
    public function restore(mixed $record, array $version, array $fields, array $input): void
    {
        throw new \LogicException('This kind of item cannot be restored.');
    }

    /** Is the stored image (a base such as storage/uploads/abc, or a file path) still on disk? */
    public static function imageExists(?string $path): bool
    {
        if (blank($path)) {
            return true;
        }
        $file = preg_match('/\.(webp|png|jpe?g|ico)$/i', $path) ? $path : $path.'-800.webp';

        return str_starts_with($file, 'storage/') ? Storage::disk('public')->exists(Str::after($file, 'storage/')) : is_file(public_path($file));
    }

    /** Drop image fields whose file is gone. */
    protected function checkImages(array &$version, array $fields): array
    {
        $warnings = [];
        foreach ($fields as $field) {
            if (! empty($version[$field]) && ! self::imageExists($version[$field])) {
                $warnings[$field] = 'The photo of this version no longer exists. The current one will be kept.';
                unset($version[$field]);
            }
        }

        return $warnings;
    }
}
