<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Serves files uploaded in the admin (/storage/uploads/..., /storage/branding/...).
 * A web server that follows the public/storage link answers these itself; this takes over when it does not (the live host) or the
 * link is missing, so a saved photo always shows.
 */
class UploadController extends Controller
{
    public function __invoke(string $folder, string $file)
    {
        $disk = Storage::disk('public');
        abort_unless($disk->exists("$folder/$file"), 404);

        // Upload names are random or time-stamped and never reused, so browsers may keep them for a year.
        return response()->file($disk->path("$folder/$file"), ['Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}
