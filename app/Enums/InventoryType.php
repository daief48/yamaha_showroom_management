<?php

namespace App\Enums;

/** color(): gray|yellow|blue|indigo|purple|green|red|orange|teal */
enum InventoryType: string
{
    use HasOptions;

    case Purchase = 'purchase';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case ReservationRelease = 'reservation_release';

    public function color(): string
    {
        return match ($this) {
            self::Purchase => 'green',
            self::Sale => 'blue',
            self::Adjustment => 'yellow',
            self::Return => 'orange',
            self::ReservationRelease => 'gray',
        };
    }
}
