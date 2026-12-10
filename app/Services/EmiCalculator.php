<?php

namespace App\Services;

use InvalidArgumentException;

/** Reducing-balance EMI maths. Used by the details-page endpoint; Alpine mirrors the same formula live. */
class EmiCalculator
{
    public const MIN_TENURE = 3;

    public const MAX_TENURE = 84;

    public const MAX_RATE = 40.0;

    /**
     * @return array{price: float, down_payment: float, financed: float, rate: float, tenure: int, emi: float, total_payable: float, total_interest: float, total_cost: float}
     */
    public function calculate(float $price, float $downPayment, float $annualRate, int $months): array
    {
        if ($price <= 0) {
            throw new InvalidArgumentException('Price must be positive.');
        }
        if ($downPayment < 0 || $downPayment > $price) {
            throw new InvalidArgumentException('Down payment must be between 0 and the price.');
        }
        if ($annualRate < 0 || $annualRate > self::MAX_RATE) {
            throw new InvalidArgumentException('Interest rate out of range.');
        }
        if ($months < self::MIN_TENURE || $months > self::MAX_TENURE) {
            throw new InvalidArgumentException('Tenure out of range.');
        }

        $financed = $price - $downPayment;
        $r = $annualRate / 12 / 100;
        if ($financed == 0.0) {
            $emi = 0.0;
        } elseif ($r == 0.0) {
            $emi = $financed / $months;
        } else {
            $f = (1 + $r) ** $months;
            $emi = $financed * $r * $f / ($f - 1);
        }
        $totalPayable = $emi * $months;

        return [
            'price' => round($price, 2),
            'down_payment' => round($downPayment, 2),
            'financed' => round($financed, 2),
            'rate' => $annualRate,
            'tenure' => $months,
            'emi' => round($emi, 2),
            'total_payable' => round($totalPayable, 2),
            'total_interest' => round($totalPayable - $financed, 2),
            'total_cost' => round($totalPayable + $downPayment, 2),
        ];
    }
}
