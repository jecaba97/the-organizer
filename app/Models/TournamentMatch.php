<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'matches';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tournament_id',
        'round',
        'home_team_id',
        'away_team_id',
        'home_score',
        'away_score',
        'winner_team_id',
        'status',
        'scheduled_at',
        'details',
        'evidence_path',
        'reported_by_team_id',
        'confirmation_status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'scheduled_at' => 'datetime',
            'details' => 'array',
        ];
    }

    /**
     * The tournament this match belongs to.
     */
    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'tournament_id');
    }

    /**
     * The home team.
     */
    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    /**
     * The away team (nullable for BYE matches).
     */
    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    /**
     * The winning team.
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    /**
     * The team that reported the match score.
     */
    public function reportedByTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'reported_by_team_id');
    }
}
