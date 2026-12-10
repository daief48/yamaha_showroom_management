<?php

namespace App\Policies;

class CustomerBikePolicy extends OwnedPolicy
{
    protected string $managePermission = 'garage.manage';
}
