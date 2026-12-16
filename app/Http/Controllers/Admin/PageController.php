<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\History;
use App\Models\Page;
use App\Services\ImageService;
use App\Support\HomeContent;
use App\Support\Html;
use App\Support\PlaceContent;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        return view('admin.pages.index', ['pages' => Page::all()->sortBy(fn ($p) => array_search($p->slug, ['home', 'tours', 'destinations', 'travel-styles', 'about', 'team', 'testimonials', 'faqs', 'contact', 'terms', 'privacy']))->values()]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', ['page' => $page]);
    }

    public function update(Request $request, Page $page, ImageService $images)
    {
        $data = $request->validate(self::rules());
        if ($request->hasFile('hero_image') && blank($request->input('content.hero_image_alt'))) {
            return back()->withErrors(['content.hero_image_alt' => 'Please describe the new hero photo (alt text).'])->withInput();
        }

        if ($page->slug === 'home') {
            $this->checkHome($request, $page);
        }

        app(History::class)->track('page', $page, fn () => $this->persist($request, $page, $data, $images));

        return back()->with('status', 'Page saved.');
    }

    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'body' => ['nullable', 'string'],
            'content' => ['nullable', 'array'],
            'content.*' => ['nullable', 'string', 'max:1000'],
            // A page of this site (/packages, #quiz) or a full web, email or phone address; nothing like javascript:
            'content.hero_button_link' => ['nullable', 'string', 'max:300', PlaceContent::LINK_RULE],
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    /** Hero slides and section photos: files must be images, every slide and new photo is described, and only the slides already shown can be kept. */
    private function checkHome(Request $request, Page $page): void
    {
        $image = ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];
        $rules = [
            'slides' => ['nullable', 'array', 'max:'.HomeContent::MAX_SLIDES],
            'slides.*.file' => ['nullable', ...$image],
            'slides.*.image' => ['nullable', 'required_without:slides.*.file', Rule::in(array_column(HomeContent::slides($page), 'image'))],
            'slides.*.alt' => ['required', 'string', 'max:200'],
            'gallery' => ['nullable', 'array', 'size:'.HomeContent::GALLERY_SIZE],
            'gallery.*.file' => ['nullable', ...$image],
            'gallery.*.image' => ['nullable', 'required_without:gallery.*.file', Rule::in(array_column(HomeContent::gallery($page), 'image'))],
            'gallery.*.name' => ['required', 'string', 'max:60'],
            'photos' => ['nullable', 'array:'.implode(',', HomeContent::imageKeys())],
            'photos.*' => ['nullable', ...$image],
        ];
        $messages = [
            'slides.max' => 'Use at most '.HomeContent::MAX_SLIDES.' hero photos.',
            'slides.*.image.required_without' => 'Choose a photo for every hero slide, or remove the empty one.',
            'slides.*.alt.required' => 'Describe every hero photo (alt text).',
            'gallery.*.name.required' => 'Give every gallery photo a place name.',
        ];
        foreach (HomeContent::fields() as $key => $field) {
            if ($field[1] === 'image' && $field[3] !== '' && $request->hasFile("photos.$key")) {
                $rules["content.{$key}_alt"] = ['required', 'string', 'max:200'];
                $messages["content.{$key}_alt.required"] = 'Describe the new photo: '.$field[0].'.';
            }
        }
        $request->validate($rules, $messages);
    }

    private function persistHome(Request $request, Page $page, ImageService $images): void
    {
        $content = $page->content ?? [];

        // The marker is added by the script, so a form where the slide list never appeared cannot wipe the slides
        if ($request->boolean('slides_present')) {
            $slides = [];
            foreach ((array) $request->input('slides', []) as $i => $row) {
                $file = $request->file("slides.$i.file");
                $slides[] = ['image' => $file ? $images->store($file, $row['alt'], 70)->path : $row['image'], 'alt' => $row['alt']];
            }
            for ($n = 1; $n <= HomeContent::MAX_SLIDES; $n++) {
                unset($content["hero_slide_{$n}_image"], $content["hero_slide_{$n}_alt"]);
            }
            foreach ($slides as $i => $slide) {
                $content['hero_slide_'.($i + 1).'_image'] = $slide['image'];
                $content['hero_slide_'.($i + 1).'_alt'] = $slide['alt'];
            }
        }

        if ($request->boolean('gallery_present')) {
            $tiles = [];
            foreach ((array) $request->input('gallery', []) as $i => $row) {
                $file = $request->file("gallery.$i.file");
                $tiles[] = ['image' => $file ? $images->store($file, $row['name'])->path : $row['image'], 'name' => trim($row['name'])];
            }
            // Left as it was: keep nothing, so the gallery goes on following Destinations
            if ($tiles && $tiles !== HomeContent::galleryDefaults()) {
                foreach ($tiles as $i => $tile) {
                    $content['gallery_'.($i + 1).'_image'] = $tile['image'];
                    $content['gallery_'.($i + 1).'_name'] = $tile['name'];
                }
            } else {
                for ($n = 1; $n <= HomeContent::GALLERY_SIZE; $n++) {
                    unset($content["gallery_{$n}_image"], $content["gallery_{$n}_name"]);
                }
            }
        }

        foreach (HomeContent::imageKeys() as $key) {
            if ($file = $request->file("photos.$key")) {
                $content[$key] = $images->store($file, $request->input("content.{$key}_alt"))->path;
            } elseif ($request->boolean("reset.$key")) {
                unset($content[$key], $content[$key.'_alt']);
            }
        }

        $page->content = $content;
    }

    private function persist(Request $request, Page $page, array $data, ImageService $images): void
    {
        $page->fill([
            'title' => $data['title'],
            'seo_title' => $data['seo_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'noindex' => $request->boolean('noindex'),
        ]);
        if ($page->slug !== 'home') {
            $page->body = Html::clean($data['body'] ?? null);
        }
        if (isset($data['content'])) {
            $page->content = array_merge($page->content ?? [], $data['content']);
        }
        if ($request->boolean('hero_image_remove') && ! $request->hasFile('hero_image')) {
            $content = $page->content ?? [];
            unset($content['hero_image'], $content['hero_image_alt']);
            $page->content = $content ?: null;
        }
        if ($request->hasFile('hero_image')) {
            $page->content = array_merge($page->content ?? [], ['hero_image' => $images->store($request->file('hero_image'), $request->input('content.hero_image_alt'))->path]);
        }
        if ($page->slug === 'home') {
            $this->persistHome($request, $page, $images);
        }
        $page->save();
    }
}
