<?php

namespace App\Policies;

use App\Models\Repair;
use App\Models\User;

class RepairPolicy
{
    /**
     * Determine whether the user can update the repair.
     */
    public function update(User $user, Repair $repair): bool
    {
        return $user->id === $repair->user_id;
    }

    /**
     * Determine whether the user can delete the repair.
     */
    public function delete(User $user, Repair $repair): bool
    {
        return $user->id === $repair->user_id;
    }
}
