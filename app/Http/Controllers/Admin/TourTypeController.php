<?php

namespace App\Http\Controllers\Admin;

use App\Models\TourType;
use App\Support\PlaceContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class TourTypeController extends CrudController
{
    protected string $model = TourType::class;

    protected string $routeBase = 'admin.tour-types';

    protected function config(): array
    {
        return [
            'title' => 'Tour types', 'singular' => 'Tour type',
            'help' => 'Each tour type has its own page (menu: Tour Types), a card on the home page and a package filter.',
            'columns' => ['Name' => 'name', 'Packages' => fn ($r) => $r->packages()->count(), 'Active' => fn ($r) => $r->active ? 'Yes' : 'No'],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['name' => 'tab_label', 'label' => 'Short tab label', 'type' => 'text', 'help' => 'Used on the home page tabs and card tags, e.g. Self-Drive. Blank uses the name.'],
                ['name' => 'slug', 'label' => 'URL name', 'type' => 'text', 'help' => 'Leave blank to create it from the name.'],
                ...PlaceContent::heroFields(
                    ['name' => 'headline', 'label' => 'Headline (put *asterisks* round the accent words)', 'history_label' => 'Banner headline', 'type' => 'text', 'help' => 'The headline in the photo banner. Blank uses the name.'],
                    'intro', 'Two or three short sentences beside the quiz. Blank uses the card summary. Hidden on phones.'),
                ['section' => 'Card and menu', 'name' => 'image', 'label' => 'Card and thumbnail image', 'type' => 'image', 'alt' => 'image_alt'],
                ['section' => 'Card and menu', 'name' => 'summary', 'label' => 'Card summary (home page and other pages)', 'type' => 'textarea'],
                ['section' => 'Card and menu', 'name' => 'menu_text', 'label' => 'Menu blurb (one short line)', 'type' => 'text', 'help' => 'Shown under the photo in the Tour Types mega menu. Keep it to about 35 characters so it fits on one line.'],
                ['section' => 'Intro section', 'name' => 'intro_heading', 'label' => 'Headline (put *asterisks* round the accent words)', 'history_label' => 'Intro headline', 'type' => 'text', 'help' => 'The headline of the intro section. Blank uses "Discover" and the name.'],
                ['section' => 'Intro section', 'name' => 'intro_body', 'label' => 'Intro section content', 'type' => 'textarea', 'help' => 'Leave an empty line between paragraphs. With no text and no highlights the section is hidden. No prices or facts you have not confirmed.'],
                ['section' => 'Intro section', 'name' => 'checklist', 'label' => 'Checklist', 'type' => 'list', 'help' => 'Ticked points under the intro text. Press Enter to add the next one.'],
                ['section' => 'Intro section', 'name' => 'intro_image', 'label' => 'Intro section image', 'type' => 'image', 'alt' => 'intro_image_alt'],
                ...PlaceContent::galleryFields(),
                ...PlaceContent::sectionFields(),
                ['section' => 'Search engines', 'name' => 'seo_title', 'label' => 'SEO title', 'type' => 'text'],
                ['section' => 'Search engines', 'name' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea'],
                ['section' => 'Visibility', 'name' => 'sort', 'label' => 'Order (smaller shows first)', 'type' => 'number'],
                ['section' => 'Visibility', 'name' => 'active', 'label' => 'Show on the site', 'type' => 'checkbox'],
            ],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            ...PlaceContent::rules($record),
            'intro_heading' => ['nullable', 'string', 'max:120'],
            'intro_body' => ['nullable', 'string', 'max:5000'],
            'checklist' => ['nullable', 'array', 'max:20'],
            'checklist.*' => ['nullable', 'string', 'max:200'],
            'intro_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'intro_image_alt' => ['nullable', 'string', 'max:200', 'required_with:intro_image'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'alpha_dash', 'max:120', Rule::unique('tour_types', 'slug')->ignore($record?->id)],
            'tab_label' => ['nullable', 'string', 'max:40'],
            'headline' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:600'],
            'menu_text' => ['nullable', 'string', 'max:60'],
            'intro' => ['nullable', 'string', 'max:700'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'image_alt' => ['nullable', 'string', 'max:200', 'required_with:image'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
