<?php

namespace App\Policies;

use App\Models\ExecutionHistory;
use App\Models\User;

class ExecutionHistoryPolicy
{
    public function view(User $user, ExecutionHistory $executionHistory): bool
    {
        return $executionHistory->user_id === $user->id;
    }
}
