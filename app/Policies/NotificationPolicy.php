<?php

namespace App\Policies;

class NotificationPolicy extends OwnedPolicy
{
    protected string $managePermission = 'notifications.manage';
}
