<?php

namespace App\Policies;

class BikeBookingPolicy extends OwnedPolicy
{
    protected string $managePermission = 'bookings.manage';
}
