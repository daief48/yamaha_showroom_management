<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OrderPolicy extends OwnedPolicy
{
    protected string $managePermission = 'orders.manage';

    /** Customers cannot edit or delete orders; staff only. */
    public function update(User $user, Model $model): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->manages($user);
    }
}
