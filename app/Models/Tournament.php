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
     * Default customization settings for tournaments.
     *
     * @var array<string, mixed>
     */
    public const DEFAULT_SETTINGS = [
        'series' => [
            'group_stage' => 'bo1',
            'knockout' => 'bo3',
            'final' => 'bo5',
        ],
        'scoring' => [
            'win' => 3,
            'draw' => 1,
            'loss' => 0,
            'series_scoring' => false,
            'series_clean_win' => 3,
            'series_close_win' => 2,
            'series_close_loss' => 1,
            'series_clean_loss' => 0,
            'tiebreakers' => ['head_to_head', 'goal_difference', 'goals_for'],
        ],
        'participation' => [
            'min_roster' => 1,
            'max_roster' => 20,
            'visibility' => 'public',
        ],
        'validation' => [
            'mode' => 'direct',
        ],
    ];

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
        'settings',
        'invite_code',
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
            'settings' => 'array',
        ];
    }

    /**
     * Retrieve a tournament customization rule with safe fallback defaults.
     */
    public function getRule(string $path, mixed $default = null): mixed
    {
        $value = data_get($this->settings, $path);

        if ($value !== null) {
            return $value;
        }

        return $default ?? data_get(self::DEFAULT_SETTINGS, $path);
    }

    /**
     * Determine the series format (bo1, bo2, bo3, bo5, bo7) for a given match.
     */
    public function getSeriesFormatForMatch(TournamentMatch $match): string
    {
        if ($this->format === 'league') {
            return (string) $this->getRule('series.group_stage', 'bo1');
        }

        $matchesInRound = $this->relationLoaded('matches')
            ? $this->matches->where('round', $match->round)->count()
            : $this->matches()->where('round', $match->round)->count();

        $totalTeams = $this->relationLoaded('teams')
            ? $this->teams->count()
            : $this->teams()->count();

        $isFinal = $matchesInRound === 1 || $totalTeams <= 2;

        return $isFinal
            ? (string) $this->getRule('series.final', 'bo5')
            : (string) $this->getRule('series.knockout', 'bo3');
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

        $approvedMatches = $matches->filter(function (TournamentMatch $match) use ($table): bool {
            return $match->status === 'completed'
                && ($match->confirmation_status ?? 'approved') === 'approved'
                && $match->home_team_id !== null
                && $match->away_team_id !== null
                && $match->home_score !== null
                && $match->away_score !== null
                && isset($table[$match->home_team_id], $table[$match->away_team_id]);
        });

        foreach ($approvedMatches as $match) {
            $homeId = $match->home_team_id;
            $awayId = $match->away_team_id;
            $homeScore = (int) $match->home_score;
            $awayScore = (int) $match->away_score;

            $table[$homeId]['pj']++;
            $table[$awayId]['pj']++;

            $table[$homeId]['gf'] += $homeScore;
            $table[$homeId]['gc'] += $awayScore;
            $table[$awayId]['gf'] += $awayScore;
            $table[$awayId]['gc'] += $homeScore;

            [$homePts, $awayPts] = $this->calculateMatchPoints($homeScore, $awayScore);
            $table[$homeId]['pts'] += $homePts;
            $table[$awayId]['pts'] += $awayPts;

            if ($homeScore > $awayScore) {
                $table[$homeId]['g']++;
                $table[$awayId]['p']++;
            } elseif ($homeScore < $awayScore) {
                $table[$awayId]['g']++;
                $table[$homeId]['p']++;
            } else {
                $table[$homeId]['e']++;
                $table[$awayId]['e']++;
            }
        }

        foreach ($table as &$row) {
            $row['dg'] = $row['gf'] - $row['gc'];
        }
        unset($row);

        $tiebreakers = (array) $this->getRule('scoring.tiebreakers', ['head_to_head', 'goal_difference', 'goals_for']);
        $h2hPointsByPts = $this->buildHeadToHeadPointsMap($table, $approvedMatches, $tiebreakers);

        return collect($table)
            ->sort(function (array $a, array $b) use ($tiebreakers, $h2hPointsByPts): int {
                if ($b['pts'] !== $a['pts']) {
                    return $b['pts'] <=> $a['pts'];
                }

                foreach ($tiebreakers as $tiebreaker) {
                    $cmp = match ($tiebreaker) {
                        'head_to_head' => ($h2hPointsByPts[$a['pts']][$b['team']->id] ?? 0)
                            <=> ($h2hPointsByPts[$a['pts']][$a['team']->id] ?? 0),
                        'goal_difference' => $b['dg'] <=> $a['dg'],
                        'goals_for' => $b['gf'] <=> $a['gf'],
                        'fewest_losses' => $a['p'] <=> $b['p'],
                        default => 0,
                    };

                    if ($cmp !== 0) {
                        return $cmp;
                    }
                }

                return $a['team']->name <=> $b['team']->name;
            })
            ->values();
    }

    /**
     * Calculate awarded points [homePts, awayPts] for a match based on scoring rules.
     *
     * @return array{0: int, 1: int}
     */
    private function calculateMatchPoints(int $homeScore, int $awayScore): array
    {
        if ($homeScore === $awayScore) {
            $draw = (int) $this->getRule('scoring.draw', 1);

            return [$draw, $draw];
        }

        $seriesScoring = (bool) $this->getRule('scoring.series_scoring', false);

        if ($seriesScoring) {
            $cleanWin = (int) $this->getRule('scoring.series_clean_win', 3);
            $closeWin = (int) $this->getRule('scoring.series_close_win', 2);
            $closeLoss = (int) $this->getRule('scoring.series_close_loss', 1);
            $cleanLoss = (int) $this->getRule('scoring.series_clean_loss', 0);

            if ($homeScore > $awayScore) {
                return $awayScore === 0 ? [$cleanWin, $cleanLoss] : [$closeWin, $closeLoss];
            }

            return $homeScore === 0 ? [$cleanLoss, $cleanWin] : [$closeLoss, $closeWin];
        }

        $win = (int) $this->getRule('scoring.win', 3);
        $loss = (int) $this->getRule('scoring.loss', 0);

        return $homeScore > $awayScore ? [$win, $loss] : [$loss, $win];
    }

    /**
     * Precompute head-to-head points among teams tied on total points.
     *
     * @param  array<int, array<string, mixed>>  $table
     * @param  Collection<int, TournamentMatch>  $approvedMatches
     * @param  array<int, string>  $tiebreakers
     * @return array<int, array<int, int>>
     */
    private function buildHeadToHeadPointsMap(array $table, Collection $approvedMatches, array $tiebreakers): array
    {
        if (! in_array('head_to_head', $tiebreakers, true)) {
            return [];
        }

        $teamsByPts = [];
        foreach ($table as $teamId => $row) {
            $teamsByPts[$row['pts']][] = $teamId;
        }

        $h2hMap = [];

        foreach ($teamsByPts as $pts => $tiedIds) {
            if (count($tiedIds) < 2) {
                continue;
            }

            $tiedLookup = array_flip($tiedIds);
            $h2hMap[$pts] = array_fill_keys($tiedIds, 0);

            foreach ($approvedMatches as $match) {
                if (! isset($tiedLookup[$match->home_team_id], $tiedLookup[$match->away_team_id])) {
                    continue;
                }

                [$homePts, $awayPts] = $this->calculateMatchPoints((int) $match->home_score, (int) $match->away_score);
                $h2hMap[$pts][$match->home_team_id] += $homePts;
                $h2hMap[$pts][$match->away_team_id] += $awayPts;
            }
        }

        return $h2hMap;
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
