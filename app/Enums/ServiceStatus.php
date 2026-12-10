<?php

namespace App\Enums;

/** color(): gray|yellow|blue|indigo|purple|green|red|orange|teal */
enum ServiceStatus: string
{
    use HasOptions;

    case Received = 'received';
    case InProgress = 'in_progress';
    case QualityCheck = 'quality_check';
    case Completed = 'completed';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function color(): string
    {
        return match ($this) {
            self::Received => 'yellow',
            self::InProgress => 'blue',
            self::QualityCheck => 'purple',
            self::Completed => 'green',
            self::Delivered => 'teal',
            self::Cancelled => 'red',
        };
    }
}
