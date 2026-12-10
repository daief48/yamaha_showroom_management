<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Auto-generates a unique slug from `$slugSource` (default `name`) when empty; route key = slug. */
trait GeneratesSlug
{
    public static function bootGeneratesSlug(): void
    {
        static::saving(function ($model) {
            $source = $model->slugSource ?? 'name';
            if (empty($model->slug) && ! empty($model->{$source})) {
                $model->slug = static::uniqueSlug($model->{$source}, $model->getKey());
            }
        });
    }

    public static function uniqueSlug(string $value, $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'item';
        $slug = $base;
        $i = 2;
        while (static::withoutGlobalScopes()
            ->when(in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive(static::class)), fn ($q) => $q->withTrashed())
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
