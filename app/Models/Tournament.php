<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Tournament extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'game',
        'description',
        'format',
        'max_teams',
        'status',
        'start_date',
        'organizer_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'max_teams' => 'integer',
        ];
    }

    /**
     * The user who organized this tournament.
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * Teams enrolled in this tournament.
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'tournament_team')
            ->withPivot('registered_at');
    }

    /**
     * Matches belonging to this tournament.
     */
    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class, 'tournament_id');
    }

    /**
     * Dynamically calculate league standings (PJ, G, E, P, GF, GC, DG, PTS).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getStandings(): Collection
    {
        $teams = $this->relationLoaded('teams') ? $this->teams : $this->teams()->get();
        $matches = $this->relationLoaded('matches') ? $this->matches : $this->matches()->get();

        $table = [];

        foreach ($teams as $team) {
            $table[$team->id] = [
                'team' => $team,
                'pj' => 0,
                'g' => 0,
                'e' => 0,
                'p' => 0,
                'gf' => 0,
                'gc' => 0,
                'dg' => 0,
                'pts' => 0,
            ];
        }

        foreach ($matches as $match) {
            if (
                $match->status !== 'completed'
                || $match->home_team_id === null
                || $match->away_team_id === null
                || $match->home_score === null
                || $match->away_score === null
            ) {
                continue;
            }

            $homeId = $match->home_team_id;
            $awayId = $match->away_team_id;

            if (! isset($table[$homeId]) || ! isset($table[$awayId])) {
                continue;
            }

            $homeScore = (int) $match->home_score;
            $awayScore = (int) $match->away_score;

            $table[$homeId]['pj']++;
            $table[$awayId]['pj']++;

            $table[$homeId]['gf'] += $homeScore;
            $table[$homeId]['gc'] += $awayScore;
            $table[$awayId]['gf'] += $awayScore;
            $table[$awayId]['gc'] += $homeScore;

            if ($homeScore > $awayScore) {
                $table[$homeId]['g']++;
                $table[$homeId]['pts'] += 3;
                $table[$awayId]['p']++;
            } elseif ($homeScore < $awayScore) {
                $table[$awayId]['g']++;
                $table[$awayId]['pts'] += 3;
                $table[$homeId]['p']++;
            } else {
                $table[$homeId]['e']++;
                $table[$awayId]['e']++;
                $table[$homeId]['pts'] += 1;
                $table[$awayId]['pts'] += 1;
            }
        }

        foreach ($table as &$row) {
            $row['dg'] = $row['gf'] - $row['gc'];
        }
        unset($row);

        return collect($table)
            ->sort(function (array $a, array $b): int {
                return [$b['pts'], $b['dg'], $b['gf'], $a['team']->name]
                    <=> [$a['pts'], $a['dg'], $a['gf'], $b['team']->name];
            })
            ->values();
    }

    /**
     * Create knockout matches for a given round, resolving BYE if team count is odd.
     *
     * @param  array<int, int>  $teamIds
     */
    public function createKnockoutRound(int $round, array $teamIds): void
    {
        $teamIds = array_values($teamIds);
        $count = count($teamIds);

        for ($i = 0; $i < $count; $i += 2) {
            $homeId = $teamIds[$i];
            $awayId = $teamIds[$i + 1] ?? null;

            if ($awayId === null) {
                $this->matches()->create([
                    'round' => $round,
                    'home_team_id' => $homeId,
                    'away_team_id' => null,
                    'winner_team_id' => $homeId,
                    'status' => 'completed',
                ]);
            } else {
                $this->matches()->create([
                    'round' => $round,
                    'home_team_id' => $homeId,
                    'away_team_id' => $awayId,
                    'status' => 'pending',
                ]);
            }
        }
    }
}
