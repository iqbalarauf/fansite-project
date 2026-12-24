<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesContent;

class CustomPagePolicy
{
    use AuthorizesContent;

    protected function canAccessContent(User $user, mixed $content = null): bool
    {
        return $user->canAccessPages() && ! $user->isContentCreator();
    }
}
