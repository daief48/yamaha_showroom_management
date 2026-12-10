<?php

namespace App\Services\Catalog;

use App\Services\ImageUploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Shared image-gallery handling for Bike and Product forms.
 * Form fields: thumbnail (file), images[] (files), remove_images[] (ids), image_order[] (existing ids in order), cover_image_id (existing id).
 */
class GalleryService
{
    public function __construct(private ImageUploader $uploader) {}

    public function sync(Model $model, Request $request, string $dir): void
    {
        $images = $model->images()->get();

        // remove
        $remove = array_map('intval', (array) $request->input('remove_images', []));
        foreach ($images->whereIn('id', $remove) as $img) {
            $this->removeImage($model, $img);
        }
        $images = $model->images()->get();

        // reorder existing
        foreach (array_values(array_map('intval', (array) $request->input('image_order', []))) as $pos => $id) {
            $model->images()->whereKey($id)->update(['sort' => $pos]);
        }

        // new uploads
        $next = (int) $model->images()->max('sort') + 1;
        foreach ((array) $request->file('images', []) as $file) {
            $model->images()->create(['path' => $this->uploader->store($file, $dir, null, 'images'), 'sort' => $next++]);
        }

        // thumbnail upload wins, then explicit cover choice
        if ($request->hasFile('thumbnail')) {
            $inGallery = $model->images()->where('path', $model->thumbnail)->exists();
            $model->thumbnail = $this->uploader->store($request->file('thumbnail'), $dir, $inGallery ? null : $model->thumbnail, 'thumbnail');
        } elseif ($request->filled('cover_image_id')) {
            $cover = $model->images()->whereKey((int) $request->input('cover_image_id'))->first();
            if ($cover) {
                $model->thumbnail = $cover->path;
            }
        }
        // fall back to first gallery image when no thumbnail
        if (! $model->thumbnail && ($first = $model->images()->first())) {
            $model->thumbnail = $first->path;
        }
        if ($model->isDirty('thumbnail')) {
            $model->save();
        }
    }

    public function removeImage(Model $model, Model $image): void
    {
        if ($model->thumbnail === $image->path) {
            $model->thumbnail = null;
            $model->save();
        }
        $this->uploader->delete($image->path);
        $image->delete();
    }

    public function deleteAll(Model $model): void
    {
        foreach ($model->images()->get() as $img) {
            $this->uploader->delete($img->path);
        }
        $this->uploader->delete($model->thumbnail);
    }
}
