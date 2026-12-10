<?php

namespace App\Policies;

class ReviewPolicy extends OwnedPolicy
{
    protected string $managePermission = 'reviews.manage';
}
