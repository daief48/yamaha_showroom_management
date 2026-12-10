<?php

namespace App\Policies;

class AddressPolicy extends OwnedPolicy
{
    protected string $managePermission = 'customers.manage';
}
