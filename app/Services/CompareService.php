<?php

namespace App\Services;

use App\Models\Bike;
use Illuminate\Support\Collection;

/** Session-backed bike comparison (max 4). */
class CompareService
{
    public const MAX = 4;

    private const KEY = 'compare.bikes';

    /** @return int[] */
    public function ids(): array
    {
        return array_values(array_unique(array_map('intval', (array) session(self::KEY, []))));
    }

    public function count(): int
    {
        return count($this->ids());
    }

    public function has(int $id): bool
    {
        return in_array($id, $this->ids(), true);
    }

    /** @return array{ok: bool, message: string} */
    public function add(Bike $bike): array
    {
        $ids = $this->ids();
        if (in_array($bike->id, $ids, true)) {
            return ['ok' => true, 'message' => 'Already in your comparison.'];
        }
        if (count($ids) >= self::MAX) {
            return ['ok' => false, 'message' => 'You can compare up to '.self::MAX.' bikes. Remove one first.'];
        }
        $ids[] = $bike->id;
        session([self::KEY => $ids]);

        return ['ok' => true, 'message' => $bike->name.' added to compare.'];
    }

    public function remove(Bike $bike): void
    {
        session([self::KEY => array_values(array_diff($this->ids(), [$bike->id]))]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** @return Collection<int,Bike> in session order; stale/inactive ids are dropped. */
    public function bikes(): Collection
    {
        $ids = $this->ids();
        if (! $ids) {
            return collect();
        }
        $bikes = Bike::active()->with(['brand', 'category', 'specifications'])->whereIn('id', $ids)->get()->keyBy('id');
        $ordered = collect($ids)->map(fn ($id) => $bikes->get($id))->filter()->values();
        if ($ordered->count() !== count($ids)) {
            session([self::KEY => $ordered->pluck('id')->all()]);
        }

        return $ordered;
    }

    /** Light payload for the floating tray. */
    public function tray(): array
    {
        return $this->bikes()->map(fn (Bike $b) => [
            'id' => $b->id, 'slug' => $b->slug, 'name' => $b->name, 'image' => $b->thumbnail_url,
        ])->all();
    }

    /**
     * Rows: [['group'=>..,'label'=>..,'values'=>[bikeId=>display], 'best'=>[bikeId,...]]]
     */
    public function table(Collection $bikes): array
    {
        $rows = [];
        // direction: 'high' = larger is better, 'low' = smaller is better, null = no highlight
        $core = [
            ['Overview', 'Price', fn (Bike $b) => $b->final_price, fn ($v) => money($v), 'low'],
            ['Overview', 'Condition', fn (Bike $b) => $b->condition?->label(), null, null],
            ['Overview', 'Model year', fn (Bike $b) => $b->model_year, null, 'high'],
            ['Engine', 'Engine (cc)', fn (Bike $b) => $b->engine_cc, fn ($v) => $v.' cc', 'high'],
            ['Engine', 'Power', fn (Bike $b) => $b->power, null, 'high'],
            ['Engine', 'Torque', fn (Bike $b) => $b->torque, null, 'high'],
            ['Engine', 'Transmission', fn (Bike $b) => $b->transmission, null, null],
            ['Engine', 'Fuel type', fn (Bike $b) => $b->fuel_type, null, null],
            ['Performance', 'Top speed', fn (Bike $b) => $b->top_speed, null, 'high'],
            ['Performance', 'Mileage', fn (Bike $b) => $b->mileage, null, 'high'],
            ['Performance', 'Weight', fn (Bike $b) => $b->weight, null, 'low'],
            ['Availability', 'Stock', fn (Bike $b) => $b->stock > 0 ? 'In stock ('.$b->stock.')' : 'Sold out', null, null],
        ];
        foreach ($core as [$group, $label, $get, $fmt, $dir]) {
            $raw = [];
            foreach ($bikes as $b) {
                $raw[$b->id] = $get($b);
            }
            if (! collect($raw)->contains(fn ($v) => $v !== null && $v !== '')) {
                continue;
            }
            $rows[] = $this->row($group, $label, $raw, $fmt, $dir);
        }

        // union of free-form specs
        $keys = [];
        foreach ($bikes as $b) {
            foreach ($b->specifications as $s) {
                $keys[$s->group.'|'.$s->key] ??= [$s->group, $s->key];
            }
        }
        foreach ($keys as [$group, $key]) {
            $raw = [];
            foreach ($bikes as $b) {
                $raw[$b->id] = $b->specifications->first(fn ($s) => $s->group === $group && $s->key === $key)?->value;
            }
            $rows[] = $this->row($group ?: 'Specifications', $key, $raw, null, null);
        }

        return $rows;
    }

    private function row(string $group, string $label, array $raw, ?callable $fmt, ?string $dir): array
    {
        $values = [];
        foreach ($raw as $id => $v) {
            $values[$id] = ($v === null || $v === '') ? null : ($fmt ? $fmt($v) : (string) $v);
        }
        $best = [];
        if ($dir && count(array_filter($raw, fn ($v) => $v !== null && $v !== '')) > 1) {
            $nums = [];
            foreach ($raw as $id => $v) {
                if ($v !== null && $v !== '' && preg_match('/-?\d+(?:\.\d+)?/', str_replace(',', '', (string) $v), $m)) {
                    $nums[$id] = (float) $m[0];
                }
            }
            if (count($nums) > 1 && count(array_unique($nums)) > 1) {
                $target = $dir === 'high' ? max($nums) : min($nums);
                $best = array_keys(array_filter($nums, fn ($n) => $n == $target));
            }
        }

        return compact('group', 'label', 'values', 'best');
    }
}
