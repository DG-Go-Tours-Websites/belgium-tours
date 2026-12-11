<?php

namespace App\Services\History;

use App\Http\Controllers\Admin\PackageController;
use App\Models\Destination;
use App\Models\Experience;
use App\Models\Package;
use App\Models\TourType;
use App\Models\TravelStyle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

/** A package with its gallery, itinerary, FAQs and its destination and travel style ticks. */
class PackageResource extends ModelResource
{
    public string $type = 'package';

    public string $area = 'Packages';

    public string $typeLabel = 'Package';

    public string $model = Package::class;

    protected string $titleColumn = 'title';

    protected function labels(): array
    {
        return [
            'price_from' => 'From price', 'tour_type_id' => 'Tour type', 'destination_id' => 'Region', 'faqs' => 'FAQs',
            'experience_ids' => 'Destinations', 'travel_style_ids' => 'Travel styles', 'hero_image' => 'Hero photo',
            'hero_image_alt' => 'Hero photo description', 'is_published' => 'Published', 'is_featured' => 'Featured', 'noindex' => 'Hidden from Google',
        ];
    }

    protected function values(Model $record): array
    {
        $values = [];
        foreach ($record->getFillable() as $field) {
            $values[$field] = $record->{$field};
        }
        $values['experience_ids'] = $record->experiences()->pluck('experiences.id')->sort()->values()->all();
        $values['travel_style_ids'] = $record->travelStyles()->pluck('travel_styles.id')->sort()->values()->all();
        $values['gallery'] = $record->images()->reorder('id')->get()->map(fn ($i) => ['path' => $i->path, 'alt' => $i->alt, 'sort' => (int) $i->sort])->all();

        return $values;
    }

    public function usable(array &$version): array
    {
        $warnings = $this->checkImages($version, ['hero_image', 'social_image']);
        $warnings += $this->checkLinks($version, 'experience_ids', Experience::class, 'destination(s)');
        $warnings += $this->checkLinks($version, 'travel_style_ids', TravelStyle::class, 'travel style(s)');

        foreach (['tour_type_id' => [TourType::class, 'tour type'], 'destination_id' => [Destination::class, 'region']] as $field => [$model, $what]) {
            if (! empty($version[$field]) && ! $model::whereKey($version[$field])->exists()) {
                $warnings[$field] = "The $what of this version no longer exists (or is in Trash). The current one will be kept.";
                unset($version[$field]);
            }
        }
        if (! empty($version['gallery'])) {
            $kept = array_values(array_filter($version['gallery'], fn ($i) => self::imageExists($i['path'])));
            if ($missing = count($version['gallery']) - count($kept)) {
                $warnings['gallery'] = "$missing gallery photo(s) no longer exist and will be left out.";
                $version['gallery'] = $kept;
            }
        }

        return $warnings;
    }

    protected function apply(Model $record, array $data, array $chosen): void
    {
        /** @var Package $record */
        $input = $data;
        foreach (['highlights', 'inclusions', 'exclusions'] as $list) {
            $input[$list] = implode("\n", (array) ($data[$list] ?? []));
        }
        $input['itinerary'] = (array) ($data['itinerary'] ?? []);
        $input['faqs'] = (array) ($data['faqs'] ?? []);

        $rules = PackageController::rules($record, filled($input['price_from'] ?? null));
        unset($rules['hero_image'], $rules['social_image'], $rules['new_images.*.file'], $rules['new_images.*.alt'], $rules['existing.*.alt'], $rules['existing.*.sort']);
        $rules['gallery.*.alt'] = ['required', 'string', 'max:200'];
        $valid = Validator::make($input, $rules, PackageController::MESSAGES)->validate();

        $record->fill(PackageController::attributes($valid) + [
            'hero_image' => $data['hero_image'] ?? null,
            'hero_image_alt' => $data['hero_image_alt'] ?? null,
            'social_image' => $data['social_image'] ?? null,
            'noindex' => (bool) ($data['noindex'] ?? false),
            'is_published' => (bool) ($data['is_published'] ?? false),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'sort' => (int) ($data['sort'] ?? 0),
        ])->save();

        foreach (['experience_ids' => 'experiences', 'travel_style_ids' => 'travelStyles'] as $field => $relation) {
            if (in_array($field, $chosen, true)) {
                $record->{$relation}()->sync(self::keepTrashedLinks($record->{$relation}(), $data[$field] ?? []));
            }
        }
        if (in_array('gallery', $chosen, true)) {
            $have = $record->images()->get()->keyBy('path');
            foreach ($data['gallery'] ?? [] as $photo) {
                $row = $have->pull($photo['path']);
                $row ? $row->update($photo) : $record->images()->create($photo);
            }
            $have->each->delete();
        }
    }
}
