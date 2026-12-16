<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A travel style (a theme for a Belgium trip: medieval cities, art and architecture, ...): one tile in the Travel Styles menu and one page of its own. */
class TravelStyle extends Model
{
    use Trashable;

    protected $fillable = ['name', 'hero_title', 'intro_heading', 'slug', 'description', 'intro', 'checklist', 'intro_image', 'intro_image_alt', 'image', 'image_alt', 'image_focus', 'seo_title', 'meta_description', 'sort', 'active', 'hero_text', ...\App\Support\PlaceContent::COLUMNS];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'checklist' => 'array', 'gallery' => 'array'];
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'package_travel_style');
    }

    public function scopeActive($q)
    {
        return $q->where('active', true)->orderBy('sort');
    }
}