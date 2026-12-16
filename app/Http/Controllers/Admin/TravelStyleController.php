<?php

namespace App\Http\Controllers\Admin;

use App\Models\TravelStyle;
use App\Support\PlaceContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class TravelStyleController extends CrudController
{
    protected string $model = TravelStyle::class;

    protected string $routeBase = 'admin.travel-styles';

    protected function config(): array
    {
        return [
            'title' => 'Travel styles', 'singular' => 'Travel style',
            'help' => 'The themes in the Travel Styles menu (medieval cities, food and chocolate, ...). Each has its own page. Tick the styles a trip belongs to on the package screen; the trip counts are worked out from that.',
            'columns' => ['Name' => 'name', 'Tours' => fn ($r) => $r->packages()->count(), 'Active' => fn ($r) => $r->active ? 'Yes' : 'No'],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'URL name', 'type' => 'text', 'help' => 'Leave blank to create it from the name. The page is /travel-styles/url-name.'],
                ...PlaceContent::heroFields(
                    ['name' => 'hero_title', 'label' => 'Headline (put *asterisks* round the accent words)', 'history_label' => 'Banner headline', 'type' => 'text', 'help' => 'The headline in the photo banner, shown on one line, so keep it short. Blank uses the name.'],
                    'hero_text', 'Under the headline. Blank uses the short description. Hidden on phones.'),
                ['section' => 'Card and menu', 'name' => 'image', 'label' => 'Card and thumbnail image', 'type' => 'image', 'alt' => 'image_alt'],
                ['section' => 'Card and menu', 'name' => 'description', 'label' => 'Short line', 'type' => 'textarea', 'help' => 'One sentence. Shown in the menu, on the cards and under the headline.'],
                ['section' => 'Card and menu', 'name' => 'image_focus', 'label' => 'Photo focus (optional)', 'type' => 'text', 'help' => 'Where to centre the photo when it is cropped, as two percentages, e.g. 30% 50% (left, top).'],
                ['section' => 'Intro section', 'name' => 'intro_heading', 'label' => 'Headline (put *asterisks* round the accent words)', 'history_label' => 'Intro headline', 'type' => 'text', 'help' => 'The headline of the intro section under the photo banner. Blank uses "Belgium for" and the name.'],
                ['section' => 'Intro section', 'name' => 'intro', 'label' => 'Intro section content', 'type' => 'textarea', 'help' => 'The text beside the photo, directly under the hero. Leave an empty line between paragraphs. Leave it all blank to hide the section. No prices or facts you have not confirmed.'],
                ['section' => 'Intro section', 'name' => 'checklist', 'label' => 'Checklist', 'type' => 'list', 'help' => 'Ticked points under the intro text. Press Enter to add the next one. No prices or promises you have not confirmed.'],
                ['section' => 'Intro section', 'name' => 'intro_image', 'label' => 'Intro section image', 'type' => 'image', 'alt' => 'intro_image_alt', 'help' => 'Shown on the left of the intro section.'],
                ...PlaceContent::galleryFields(),
                ['section' => 'Tours', 'name' => 'package_ids', 'label' => 'Tours', 'type' => 'relation', 'relation' => 'packages', 'help' => 'Tick the tours (packages) that belong here. The Tours count in the list follows what you tick. You can also set this from each package.',
                    'options' => fn () => \App\Models\Package::with('tourType')->orderBy('sort')->orderBy('title')->get()->mapWithKeys(fn ($p) => [$p->id => $p->title.($p->is_published ? '' : ' (not published)')])->all()],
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
            'hero_text' => ['nullable', 'string', 'max:700'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'alpha_dash', 'max:120', Rule::unique('travel_styles', 'slug')->ignore($record?->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'hero_title' => ['nullable', 'string', 'max:80'],
            'intro_heading' => ['nullable', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:5000'],
            'checklist' => ['nullable', 'array', 'max:20'],
            'checklist.*' => ['nullable', 'string', 'max:200'],
            'intro_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'intro_image_alt' => ['nullable', 'string', 'max:200', 'required_with:intro_image'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:packages,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'image_alt' => ['nullable', 'string', 'max:200', 'required_with:image'],
            'image_focus' => ['nullable', 'regex:/^\d{1,3}% \d{1,3}%$/'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}