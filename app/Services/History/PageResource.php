<?php

namespace App\Services\History;

use App\Http\Controllers\Admin\PageController;
use App\Models\Page;
use App\Support\Html;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** A page's own fields plus each of its text blocks ("content.hero_h1", ...). */
class PageResource extends ModelResource
{
    public string $type = 'page';

    public string $area = 'Pages';

    public string $typeLabel = 'Page';

    public string $model = Page::class;

    protected string $titleColumn = 'title';

    public function label(string $field): string
    {
        return match (true) {
            $field === 'noindex' => 'Hidden from Google',
            $field === 'content.hero_image' => 'Banner photo',
            $field === 'content.hero_image_alt' => 'Banner photo description',
            str_starts_with($field, 'content.') => Str::headline(Str::after($field, 'content.')),
            default => parent::label($field),
        };
    }

    protected function values(Model $record): array
    {
        $values = [
            'title' => $record->title, 'seo_title' => $record->seo_title, 'meta_description' => $record->meta_description,
            'noindex' => (bool) $record->noindex, 'body' => $record->body,
        ];
        foreach ((array) $record->content as $key => $value) {
            $values['content.'.$key] = $value;
        }

        return $values;
    }

    public function usable(array &$version): array
    {
        return $this->checkImages($version, ['content.hero_image']);
    }

    protected function apply(Model $record, array $data, array $chosen): void
    {
        $content = [];
        foreach ($data as $field => $value) {
            if (str_starts_with($field, 'content.')) {
                $content[Str::after($field, 'content.')] = $value;
                unset($data[$field]);
            }
        }
        $rules = PageController::rules();
        unset($rules['hero_image']);
        $valid = Validator::make($data + ['content' => $content], $rules)->validate();

        $record->fill([
            'title' => $valid['title'], 'seo_title' => $valid['seo_title'] ?? null, 'meta_description' => $valid['meta_description'] ?? null,
            'noindex' => (bool) $data['noindex'], 'content' => $content ?: null,
        ]);
        if ($record->slug !== 'home') {
            $record->body = Html::clean($data['body'] ?? null);
        }
        $record->save();
    }
}
