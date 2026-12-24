<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesContent;

class MagazinePolicy
{
    use AuthorizesContent;

    protected function canAccessContent(User $user, mixed $content = null): bool
    {
        return $user->canAccessPages() && ! $user->isContentCreator();
    }
}
