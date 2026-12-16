<?php

namespace App\Models;

use App\Models\Concerns\Trashable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TourType extends Model
{
    use Trashable;

    protected $fillable = ['name', 'tab_label', 'slug', 'headline', 'summary', 'menu_text', 'intro', 'seo_title', 'meta_description', 'image', 'image_alt', 'sort', 'active', 'intro_heading', 'intro_body', 'checklist', 'intro_image', 'intro_image_alt', ...\App\Support\PlaceContent::COLUMNS];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'checklist' => 'array', 'gallery' => 'array'];
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function scopeActive($q)
    {
        return $q->where('active', true)->orderBy('sort');
    }
}
