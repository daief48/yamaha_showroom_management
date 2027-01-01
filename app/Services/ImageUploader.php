<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImageUploader
{
    public const EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const MAX_KB = 4096;

    /**
     * Store an uploaded image with a random name and return its relative path
     * (e.g. "uploads/bikes/ab12....jpg"; resolve with asset_url()). Deletes $replace if given.
     *
     * Uses raw PHP file ops instead of Flysystem to avoid the fileinfo extension
     * dependency (the live host does not have it enabled).
     */
    public function store(UploadedFile $file, string $dir = 'uploads', ?string $replace = null, string $field = 'image'): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');

        if (! $file->isValid()
            || ! in_array($ext === 'jpeg' ? 'jpg' : $ext, self::EXT, true)
            || $file->getSize() > self::MAX_KB * 1024) {
            throw ValidationException::withMessages([$field => 'The image must be a JPG, PNG, WEBP or GIF file up to 4 MB.']);
        }

        $name = Str::random(40).'.'.($ext === 'jpeg' ? 'jpg' : $ext);
        $dir = trim($dir, '/');
        $basePath = storage_path('app/public');
        $fullDir = $basePath.'/'.$dir;

        if (! is_dir($fullDir)) {
            @mkdir($fullDir, 0775, true);
        }

        $dest = $fullDir.'/'.$name;
        if (! @move_uploaded_file($file->getRealPath(), $dest)) {
            if (! @copy($file->getRealPath(), $dest)) {
                throw ValidationException::withMessages([
                    $field => 'Could not save the image — the server\'s uploads folder is not writable.',
                ]);
            }
        }
        @chmod($dest, 0664);

        if ($replace) {
            $this->delete($replace);
        }

        return $dir.'/'.$name;
    }

    /** Delete an uploaded file (ignores bundled public/images assets and URLs). */
    public function delete(?string $path): void
    {
        if (! $path || preg_match('#^(https?:)?//#', $path) || str_starts_with($path, 'images/')) {
            return;
        }
        $full = storage_path('app/public/'.$path);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
