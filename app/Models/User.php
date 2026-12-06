<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Teams where this user is the captain/owner.
     */
    public function ownedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'captain_id');
    }

    /**
     * All teams the user belongs to.
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class)->withPivot('role', 'joined_at');
    }

    /**
     * Tournaments organized by this user.
     */
    public function organizedTournaments(): HasMany
    {
        return $this->hasMany(Tournament::class, 'organizer_id');
    }

    /**
     * Tournaments where at least one of the user's teams is enrolled,
     * excluding tournaments organized by the user.
     */
    public function participatingTournaments(): Collection
    {
        $teamIds = $this->teams()->pluck('teams.id');

        if ($teamIds->isEmpty()) {
            return new Collection();
        }

        return Tournament::query()
            ->where('organizer_id', '!=', $this->id)
            ->whereHas('teams', fn ($query) => $query->whereIn('teams.id', $teamIds))
            ->with(['teams' => fn ($query) => $query->whereIn('teams.id', $teamIds)])
            ->latest()
            ->get();
    }
}
