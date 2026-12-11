<?php

namespace App\Services\History;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class MediaResource extends ModelResource
{
    public string $type = 'media';

    public string $area = 'Media';

    public string $typeLabel = 'Photo';

    public string $model = Media::class;

    protected string $titleColumn = 'alt';

    public function fixed(): array
    {
        return ['_trashed', 'path'];
    }

    protected function labels(): array
    {
        return ['alt' => 'Description', 'path' => 'File'];
    }

    protected function values(Model $record): array
    {
        return ['path' => $record->path, 'alt' => $record->alt];
    }

    public function usable(array &$version): array
    {
        return ! empty($version['path']) && ! self::imageExists($version['path']) ? ['path' => 'The photo files are no longer on the server, so it will show as a gap.'] : [];
    }

    protected function apply(Model $record, array $data, array $chosen): void
    {
        $valid = Validator::make($data, ['alt' => ['nullable', 'string', 'max:200']])->validate();
        $record->fill(['alt' => $valid['alt'] ?? null])->save();
    }
}
