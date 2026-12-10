<?php

namespace App\Enums;

/** color(): gray|yellow|blue|indigo|purple|green|red|orange|teal */
enum PaymentStatus: string
{
    use HasOptions;

    case Unpaid = 'unpaid';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'gray',
            self::Pending => 'yellow',
            self::Paid => 'green',
            self::Failed => 'red',
            self::Refunded => 'orange',
            self::PartiallyRefunded => 'orange',
        };
    }
}
