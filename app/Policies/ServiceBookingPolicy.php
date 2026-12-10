<?php

namespace App\Policies;

class ServiceBookingPolicy extends OwnedPolicy
{
    protected string $managePermission = 'bookings.manage';
}
