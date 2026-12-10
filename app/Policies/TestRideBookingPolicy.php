<?php

namespace App\Policies;

class TestRideBookingPolicy extends OwnedPolicy
{
    protected string $managePermission = 'testrides.manage';
}
