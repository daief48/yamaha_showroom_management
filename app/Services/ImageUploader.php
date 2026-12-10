<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageUploader
{
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public const EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const MAX_KB = 4096;

    /**
     * Store an uploaded image on the public disk with a random name and return its relative path
     * (e.g. "uploads/bikes/ab12....jpg"; resolve with asset_url()). Deletes $replace if given.
     */
    public function store(UploadedFile $file, string $dir = 'uploads', ?string $replace = null, string $field = 'image'): string
    {
        if (! $file->isValid()
            || ! in_array($file->getMimeType(), self::MIMES, true)
            || ! in_array(strtolower($file->guessExtension() ?? ''), self::EXT, true)
            || $file->getSize() > self::MAX_KB * 1024) {
            throw ValidationException::withMessages([$field => 'The image must be a JPG, PNG, WEBP or GIF file up to 4 MB.']);
        }

        $name = Str::random(40).'.'.($file->guessExtension() === 'jpeg' ? 'jpg' : $file->guessExtension());
        $path = $file->storeAs(trim($dir, '/'), $name, 'public');

        if ($replace) {
            $this->delete($replace);
        }

        return $path;
    }

    /** Delete an uploaded file (ignores bundled public/images assets and URLs). */
    public function delete(?string $path): void
    {
        if ($path && ! preg_match('#^(https?:)?//#', $path) && ! str_starts_with($path, 'images/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
