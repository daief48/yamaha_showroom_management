<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_KEY = 'app.settings';

    private ?array $memo = null;

    /** @return array<string,mixed> key => value */
    public function all(): array
    {
        if ($this->memo !== null) {
            return $this->memo;
        }
        try {
            return $this->memo = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
        } catch (\Throwable) {
            return $this->memo = [];
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        // Fall back to the canonical default from config/settings_defaults.php.
        return $default ?? self::defaults()[$key] ?? null;
    }

    /** Flat key => default map from config/settings_defaults.php. */
    public static function defaults(): array
    {
        static $flat = null;

        return $flat ??= collect(config('settings_defaults', []))
            ->flatMap(fn ($g) => collect($g['fields'] ?? [])->map(fn ($f) => $f['default'] ?? null))->all();
    }

    /** Read an encrypted secret setting (stored via Crypt). Returns null when unset/undecryptable. */
    public function secret(string $key): ?string
    {
        $raw = $this->get($key);
        if (! $raw) {
            return null;
        }
        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public function setSecret(string $key, string $value, string $group = 'payment'): void
    {
        $this->set($key, \Illuminate\Support\Facades\Crypt::encryptString($value), $group);
    }

    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value, 'group' => $group]);
        $this->flush();
    }

    /** @param array<string,mixed> $values */
    public function setMany(array $values, string $group = 'general'): void
    {
        foreach ($values as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => is_array($v) ? json_encode($v) : $v, 'group' => $group]);
        }
        $this->flush();
    }

    public function flush(): void
    {
        $this->memo = null;
        Cache::forget(self::CACHE_KEY);
    }
}
