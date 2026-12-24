<?php

namespace App\Policies;

use App\Models\PushSubscription;
use App\Models\User;

class PushSubscriptionPolicy
{
    /**
     * A device subscription may only be removed by the user who registered it.
     */
    public function delete(User $user, PushSubscription $pushSubscription): bool
    {
        return $pushSubscription->user_id === $user->id;
    }
}
