<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Base: owner (user_id) may view/update/delete; staff with $managePermission may do anything. */
abstract class OwnedPolicy
{
    protected string $managePermission = '';

    protected function manages(User $user): bool
    {
        return $this->managePermission !== '' && $user->hasPermission($this->managePermission);
    }

    protected function owns(User $user, Model $model): bool
    {
        return (int) $model->user_id === (int) $user->id;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Model $model): bool
    {
        return $this->owns($user, $model) || $this->manages($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Model $model): bool
    {
        return $this->owns($user, $model) || $this->manages($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owns($user, $model) || $this->manages($user);
    }
}
