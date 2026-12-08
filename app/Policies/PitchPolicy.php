<?php

namespace App\Policies;

use App\Models\Pitch;
use App\Models\User;

class PitchPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Pitch $pitch): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->canManagePitches();
    }

    public function update(User $user, Pitch $pitch): bool
    {
        return $user->isAdmin() || $pitch->owner_id === $user->id;
    }

    public function delete(User $user, Pitch $pitch): bool
    {
        return $this->update($user, $pitch);
    }
}
