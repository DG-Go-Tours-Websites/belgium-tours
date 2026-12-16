<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Validates, resizes and converts uploads to WebP (480 / 800 / 1280 / 1600 px wide) using PHP's GD.
 * Files live in storage/app/public/uploads (public via the storage symlink).
 * Returns a Media row whose "path" is a base like storage/uploads/abc123 that <x-photo> turns into a responsive <img>.
 */
class ImageService
{
    public const WIDTHS = [480, 800, 1280, 1600];

    public const MAX_KB = 8192;

    public function store(UploadedFile $file, ?string $alt = null, int $quality = 80): Media
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw ValidationException::withMessages(['upload' => 'That file is not a readable image. Please use a JPG, PNG or WebP.']);
        }

        $source = $this->orient($source, $file->getRealPath());
        $origW = imagesx($source);
        $origH = imagesy($source);
        $name = Str::lower(Str::random(20));

        // Never upscale: sizes wider than the original reuse the original width.
        foreach (self::WIDTHS as $w) {
            $tw = min($w, $origW);
            $th = (int) round($origH * $tw / $origW);
            $canvas = imagecreatetruecolor($tw, $th);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $tw, $th, $origW, $origH);

            ob_start();
            imagewebp($canvas, null, $quality);
            $written = Storage::disk('public')->put("uploads/$name-$w.webp", (string) ob_get_clean());
            imagedestroy($canvas);
            $this->assertWritten($written);
        }
        imagedestroy($source);

        return Media::create([
            'path' => "storage/uploads/$name",
            'alt' => $alt,
            'width' => $origW,
            'height' => $origH,
            'variants' => self::WIDTHS,
        ]);
    }

    /** Store a file as it is (logo, favicon: they must keep their format). Returns the public path. */
    public function keep(UploadedFile $file, string $dir, string $name): string
    {
        $path = $file->storeAs($dir, $name.'-'.time().'.'.$file->extension(), 'public');
        $this->assertWritten($path !== false);

        return 'storage/'.$path;
    }

    /** Never save a path to a photo that did not reach the disk. */
    private function assertWritten(bool $written): void
    {
        if (! $written) {
            throw ValidationException::withMessages(['upload' => 'The photo could not be saved on the server (check that storage is writable). Nothing was changed.']);
        }
    }

    /** Remove a library photo for good. Its files stay on disk while any page or package still uses them. */
    public function delete(Media $media): void
    {
        if (! $this->inUse($media->path)) {
            $base = Str::after($media->path, 'storage/');
            foreach (self::WIDTHS as $w) {
                Storage::disk('public')->delete("$base-$w.webp");
            }
        }
        $media->forceDelete();
    }

    private function inUse(string $path): bool
    {
        $places = [
            'packages' => ['hero_image', 'social_image', 'description', 'highlights', 'itinerary'], 'package_images' => ['path'], 'tour_types' => ['image', 'intro_image', 'hero_image', 'gallery'],
            'experiences' => ['image', 'intro_image', 'hero_image', 'gallery'], 'travel_styles' => ['image', 'intro_image', 'hero_image', 'gallery'], 'testimonials' => ['photo'], 'team_members' => ['photo'],
            'posts' => ['image', 'body'], 'pages' => ['content', 'body'], 'settings' => ['value'], 'code_snippets' => ['code'],
        ];
        $name = basename($path); // the random file name: also found inside JSON, where slashes are escaped
        foreach ($places as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, 'like', "%{$name}%")->exists()) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Respect the camera's rotation flag on JPEGs. */
    private function orient(\GdImage $img, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $angle = match ($exif['Orientation'] ?? 1) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $angle ? (imagerotate($img, $angle, 0) ?: $img) : $img;
    }
}
