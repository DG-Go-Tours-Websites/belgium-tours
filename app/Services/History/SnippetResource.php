<?php

namespace App\Services\History;

use App\Http\Controllers\Admin\CodeSnippetController;
use App\Models\CodeSnippet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

class SnippetResource extends ModelResource
{
    public string $type = 'snippet';

    public string $area = 'Header & Footer';

    public string $typeLabel = 'Code snippet';

    public string $model = CodeSnippet::class;

    protected function labels(): array
    {
        return ['scope' => 'Runs on', 'is_active' => 'Active'];
    }

    protected function values(Model $record): array
    {
        return [
            'name' => $record->name, 'type' => $record->type, 'placement' => $record->placement, 'code' => $record->code,
            'scope' => $record->scope, 'pages' => (array) $record->pages, 'sort' => (int) $record->sort, 'is_active' => (bool) $record->is_active,
        ];
    }

    protected function apply(Model $record, array $data, array $chosen): void
    {
        $valid = Validator::make(['pages_pick' => $data['pages'] ?? []] + $data, CodeSnippetController::rules())->validate();
        // As in a normal save, the code is stored exactly as entered.
        $record->fill([
            'name' => $valid['name'], 'type' => $valid['type'], 'placement' => $valid['placement'], 'code' => $data['code'],
            'scope' => $valid['scope'], 'pages' => $valid['scope'] === 'all' ? [] : array_values($valid['pages_pick'] ?? []),
            'sort' => $valid['sort'] ?? 0, 'is_active' => (bool) $data['is_active'],
        ])->save();
    }
}
