<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class OwnedResourcePolicy
{
    public function view(User $user, Model $model): bool
    {
        return $user->role === 'admin' || (int) $model->user_id === (int) $user->id;
    }

    public function update(User $user, Model $model): bool
    {
        return (int) $model->user_id === (int) $user->id;
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->role === 'admin' || (int) $model->user_id === (int) $user->id;
    }
}
