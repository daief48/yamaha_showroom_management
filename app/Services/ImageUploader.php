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

        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'png');
        $name = Str::random(40).'.'.($ext === 'jpeg' ? 'jpg' : $ext);
        $dir = trim($dir, '/');

        // On some hosts (e.g. shared cPanel) a non-writable storage/app/public tree makes
        // PHP emit a warning that Laravel promotes to an ErrorException — a raw 500. Create
        // the target directory up front and catch any failure so the user gets a clear
        // message instead. ($file->storeAs can return false; the disk has throw => false.)
        $path = false;
        try {
            $disk = Storage::disk('public');
            if (! $disk->exists($dir)) {
                $disk->makeDirectory($dir);
            }
            $path = $file->storeAs($dir, $name, 'public');
        } catch (\Throwable $e) {
            report($e);
        }

        if (! $path) {
            throw ValidationException::withMessages([
                $field => 'Could not save the image — the server’s uploads folder is not writable. Set storage/app/public to 0775 (or run storage:link) and try again.',
            ]);
        }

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
