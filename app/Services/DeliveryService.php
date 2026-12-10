<?php

namespace App\Services;

class DeliveryService
{
    public const DISTRICTS = [
        'Bagerhat', 'Bandarban', 'Barguna', 'Barishal', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapai Nawabganj',
        'Chattogram', 'Chuadanga', "Cox's Bazar", 'Cumilla', 'Dhaka', 'Dinajpur', 'Faridpur', 'Feni', 'Gaibandha', 'Gazipur',
        'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokati', 'Jhenaidah', 'Joypurhat', 'Khagrachhari', 'Khulna',
        'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat', 'Madaripur', 'Magura', 'Manikganj', 'Meherpur',
        'Moulvibazar', 'Munshiganj', 'Mymensingh', 'Naogaon', 'Narail', 'Narayanganj', 'Narsingdi', 'Natore', 'Netrokona',
        'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur', 'Rajbari', 'Rajshahi', 'Rangamati',
        'Rangpur', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Sylhet', 'Tangail', 'Thakurgaon',
    ];

    public function zoneFor(?string $district): string
    {
        return $district !== null && strcasecmp(trim($district), 'Dhaka') === 0 ? 'dhaka' : 'outside';
    }

    public function freeThreshold(): ?float
    {
        $v = setting('free_delivery_threshold');

        return is_numeric($v) && (float) $v > 0 ? (float) $v : null;
    }

    public function charge(string $zone, float $subtotal): float
    {
        $threshold = $this->freeThreshold();
        if ($threshold !== null && $subtotal >= $threshold) {
            return 0.0;
        }
        $key = $zone === 'dhaka' ? 'delivery_charge_dhaka' : 'delivery_charge_outside';
        $default = $zone === 'dhaka' ? 60 : 120;
        $v = setting($key, $default);

        return round(is_numeric($v) ? (float) $v : (float) $default, 2);
    }

    /** @return array{zone:string,charge:float,free:bool,threshold:?float} */
    public function quote(?string $district, float $subtotal): array
    {
        $zone = $this->zoneFor($district);
        $charge = $this->charge($zone, $subtotal);

        return ['zone' => $zone, 'charge' => $charge, 'free' => $charge <= 0, 'threshold' => $this->freeThreshold()];
    }
}
