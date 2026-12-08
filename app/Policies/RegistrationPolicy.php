<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function view(User $user, Registration $registration): bool
    {
        return $user->id === $registration->user_id || $user->hasRole('admin', 'committee');
    }

    public function update(User $user, Registration $registration): bool
    {
        return $user->id === $registration->user_id
            && in_array($registration->status, ['draft', 'revision'], true);
    }

    public function review(User $user): bool
    {
        return $user->hasRole('admin', 'committee');
    }
}
