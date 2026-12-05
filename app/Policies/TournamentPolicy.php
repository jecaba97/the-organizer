<?php

namespace App\Policies;

use App\Models\Tournament;
use App\Models\User;

class TournamentPolicy
{
    /**
     * Determine whether the user can update the tournament.
     */
    public function update(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->organizer_id;
    }

    /**
     * Determine whether the user can delete the tournament.
     */
    public function delete(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->organizer_id;
    }

    /**
     * Determine whether the user can generate fixtures for the tournament.
     */
    public function generateFixtures(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->organizer_id;
    }

    /**
     * Determine whether the user can manage matches in the tournament.
     */
    public function manageMatches(User $user, Tournament $tournament): bool
    {
        return $user->id === $tournament->organizer_id;
    }
}
