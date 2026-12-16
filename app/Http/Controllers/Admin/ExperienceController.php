<?php

namespace App\Http\Controllers\Admin;

use App\Models\Experience;
use App\Support\PlaceContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ExperienceController extends CrudController
{
    protected string $model = Experience::class;

    protected string $routeBase = 'admin.experiences';

    protected function config(): array
    {
        return [
            'title' => 'Destinations', 'singular' => 'Destination',
            'help' => 'The places shown in the home page accordion and as cards on the Destinations page (Bruges, Ghent, ...). Tour counts are worked out from the tours you assign on each package.',
            'columns' => ['Name' => 'name', 'Tours' => fn ($r) => $r->packages()->count(), 'Active' => fn ($r) => $r->active ? 'Yes' : 'No'],
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'URL name', 'type' => 'text', 'help' => 'Leave blank to create it from the name.'],
                ...PlaceContent::heroFields(
                    ['name' => 'hero_title', 'label' => 'Headline (put *asterisks* round the accent words)', 'history_label' => 'Banner headline', 'type' => 'text', 'help' => 'The headline in the photo banner, shown on one line, so keep it short. Blank uses \'Explore \' and the name.'],
                    'hero_text', 'Under the headline. Blank uses the short description. Hidden on phones.'),
                ['section' => 'Card and menu', 'name' => 'image', 'label' => 'Card and thumbnail image', 'type' => 'image', 'alt' => 'image_alt'],
                ['section' => 'Card and menu', 'name' => 'description', 'label' => 'Short description', 'type' => 'textarea', 'help' => 'One or two sentences. Shown in the menu, on the cards and under the headline of the destination page.'],
                ['section' => 'Card and menu', 'name' => 'image_focus', 'label' => 'Photo focus (optional)', 'type' => 'text', 'help' => 'Where to centre the photo in the tall strips, as two percentages, e.g. 30% 50% (left, top).'],
                ['section' => 'Intro section', 'name' => 'intro_heading', 'label' => 'Headline (put *asterisks* round the accent words)', 'history_label' => 'Intro headline', 'type' => 'text', 'help' => 'The headline of the intro section under the photo banner. Blank uses "Discover" and the name.'],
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
            'slug' => ['nullable', 'alpha_dash', 'max:120', Rule::unique('experiences', 'slug')->ignore($record?->id)],
            'description' => ['nullable', 'string', 'max:600'],
            'hero_title' => ['nullable', 'string', 'max:80'],
            'intro_heading' => ['nullable', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:5000'],
            'checklist' => ['nullable', 'array', 'max:20'],
            'checklist.*' => ['nullable', 'string', 'max:200'],
            'intro_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'intro_image_alt' => ['nullable', 'string', 'max:200', 'required_with:intro_image'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'package_ids' => ['nullable', 'array'],
            'package_ids.*' => ['integer', 'exists:packages,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'image_alt' => ['nullable', 'string', 'max:200', 'required_with:image'],
            'image_focus' => ['nullable', 'regex:/^\d{1,3}% \d{1,3}%$/'],
            'sort' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ];
    }
}
