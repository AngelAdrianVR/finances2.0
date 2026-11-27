<?php

namespace App\Services;

use App\Models\User;

/**
 * Builds the payload of the authenticated user's linked people, used by the
 * "share this movement" selectors of the income and outcome forms.
 */
class LinkedUsersService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listFor(User $user): array
    {
        return $user->linkedUsers()
            ->map(fn (User $linkedUser) => [
                'id' => $linkedUser->id,
                'name' => $linkedUser->name,
                'email' => $linkedUser->email,
                'profile_photo_url' => $linkedUser->profile_photo_url,
            ])
            ->values()
            ->all();
    }
}
