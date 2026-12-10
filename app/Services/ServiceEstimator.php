<?php

namespace App\Services;

use App\Models\Service;

/**
 * Cost ESTIMATE = service base price + optional parts surcharge by engine cc band.
 * Setting `service_cc_bands`: JSON [{"max":150,"surcharge":500}, ...] (max null/omitted = no upper limit).
 */
class ServiceEstimator
{
    public const DEFAULT_BANDS = [
        ['max' => 150, 'surcharge' => 500],
        ['max' => 400, 'surcharge' => 1200],
        ['max' => 700, 'surcharge' => 2500],
        ['max' => null, 'surcharge' => 4500],
    ];

    public function bands(): array
    {
        $raw = setting('service_cc_bands');
        $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : null);
        $bands = is_array($decoded) && $decoded ? $decoded : self::DEFAULT_BANDS;
        usort($bands, fn ($a, $b) => ($a['max'] ?? PHP_INT_MAX) <=> ($b['max'] ?? PHP_INT_MAX));

        return array_map(fn ($b) => ['max' => isset($b['max']) ? (int) $b['max'] : null, 'surcharge' => (float) ($b['surcharge'] ?? 0)], $bands);
    }

    public function surchargeFor(?int $cc): float
    {
        $bands = $this->bands();
        if (! $cc) {
            return (float) ($bands[0]['surcharge'] ?? 0);
        }
        foreach ($bands as $b) {
            if ($b['max'] === null || $cc <= $b['max']) {
                return $b['surcharge'];
            }
        }

        return 0.0;
    }

    /** @return array{base:float, parts:float, total:float} */
    public function estimate(Service $service, ?int $engineCc = null, bool $includeParts = false): array
    {
        $base = (float) $service->base_price;
        $parts = $includeParts ? $this->surchargeFor($engineCc) : 0.0;

        return ['base' => $base, 'parts' => $parts, 'total' => $base + $parts];
    }
}
