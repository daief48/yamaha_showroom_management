<?php

namespace App\Enums;

/** color(): gray|yellow|blue|indigo|purple|green|red|orange|teal */
enum PaymentMethod: string
{
    use HasOptions;

    case Cod = 'cod';
    case Sslcommerz = 'sslcommerz';
    case Bkash = 'bkash';
    case Nagad = 'nagad';

    public function color(): string
    {
        return match ($this) {
            self::Cod => 'gray',
            self::Sslcommerz => 'blue',
            self::Bkash => 'red',
            self::Nagad => 'orange',
        };
    }
}
