<?php

namespace App\Enums;

/** color(): gray|yellow|blue|indigo|purple|green|red|orange|teal */
enum BikeCondition: string
{
    use HasOptions;

    case New = 'new';
    case Used = 'used';

    public function color(): string
    {
        return match ($this) {
            self::New => 'green',
            self::Used => 'orange',
        };
    }
}
