<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTournamentRequest;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TournamentController extends Controller
{
    /**
     * Display a public paginated listing of tournaments with search and filters.
     */
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $format = $request->input('format');
        $status = $request->input('status');

        $tournaments = Tournament::query()
            ->with('organizer')
            ->withCount('teams')
            ->where(function ($query) {
                $query->whereNull('settings')
                    ->orWhereNull('settings->participation->visibility')
                    ->orWhere('settings->participation->visibility', 'public');

                if (auth()->check()) {
                    $userId = auth()->id();
                    $query->orWhere('organizer_id', $userId)
                        ->orWhereHas('teams.members', function ($q) use ($userId) {
                            $q->where('users.id', $userId);
                        })
                        ->orWhereHas('teams', function ($q) use ($userId) {
                            $q->where('captain_id', $userId);
                        });
                }
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('game', 'like', "%{$search}%");
                });
            })
            ->when($format && in_array($format, ['league', 'knockout'], true), function ($query) use ($format) {
                $query->where('format', $format);
            })
            ->when($status && in_array($status, ['open', 'in_progress', 'completed'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('tournaments.index', compact('tournaments', 'search', 'format', 'status'));
    }

    /**
     * Display the public detail page of a tournament (or private if authorized).
     */
    public function show(Request $request, Tournament $tournament): View
    {
        if ($tournament->getRule('participation.visibility', 'public') === 'private') {
            $allowedInSession = in_array(
                $tournament->id,
                $request->session()->get('allowed_private_tournaments', []),
                true
            );

            $userId = auth()->id();
            $isOrganizerOrMember = auth()->check() && (
                $userId === $tournament->organizer_id
                || $tournament->teams()
                    ->where(function ($q) use ($userId) {
                        $q->where('captain_id', $userId)
                            ->orWhereHas('members', fn ($m) => $m->where('users.id', $userId));
                    })
                    ->exists()
            );

            if (! $allowedInSession && ! $isOrganizerOrMember) {
                abort(403, 'Este torneo es privado. Necesitas un enlace de invitación para acceder.');
            }
        }

        $tournament->load([
            'organizer',
            'teams.captain',
            'matches' => fn ($query) => $query
                ->with(['homeTeam', 'awayTeam', 'winner'])
                ->orderBy('round')
                ->orderBy('id'),
        ]);

        $matchesByRound = $tournament->matches->groupBy('round');
        $standings = $tournament->format === 'league'
            ? $tournament->getStandings()
            : collect();

        $eligibleTeams = collect();
        if (auth()->check()) {
            $enrolledIds = $tournament->teams->pluck('id');
            $eligibleTeams = auth()->user()
                ->ownedTeams()
                ->whereNotIn('id', $enrolledIds)
                ->orderBy('name')
                ->get();
        }

        return view('tournaments.show', compact(
            'tournament',
            'matchesByRound',
            'standings',
            'eligibleTeams'
        ));
    }

    /**
     * Grant session access to a private tournament via invite code and redirect to it.
     */
    public function joinByInvite(Request $request, string $code): RedirectResponse
    {
        $tournament = Tournament::where('invite_code', $code)->firstOrFail();

        $allowed = $request->session()->get('allowed_private_tournaments', []);
        if (! in_array($tournament->id, $allowed, true)) {
            $allowed[] = $tournament->id;
            $request->session()->put('allowed_private_tournaments', $allowed);
        }

        return redirect()->route('tournaments.show', $tournament);
    }

    /**
     * Show the form for creating a new tournament.
     */
    public function create(): View
    {
        return view('tournaments.create');
    }

    /**
     * Store a newly created tournament in storage.
     */
    public function store(StoreTournamentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['organizer_id'] = auth()->id();
        $data['status'] = 'open';

        $settings = $this->mergeSettings($data['settings'] ?? []);
        $data['settings'] = $settings;

        if (($settings['participation']['visibility'] ?? 'public') === 'private') {
            do {
                $code = Str::upper(Str::random(8));
            } while (Tournament::where('invite_code', $code)->exists());

            $data['invite_code'] = $code;
        }

        $tournament = Tournament::create($data);

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'tournament-created');
    }

    /**
     * Remove the specified tournament from storage.
     */
    public function destroy(Tournament $tournament): RedirectResponse
    {
        $this->authorize('delete', $tournament);

        $tournament->delete();

        return redirect()
            ->route('tournaments.index')
            ->with('status', 'tournament-deleted');
    }

    /**
     * Enroll one of the authenticated captain's teams in an open tournament.
     */
    public function enrollTeam(Request $request, Tournament $tournament): RedirectResponse
    {
        $validated = $request->validate([
            'team_id' => ['required', 'integer', 'exists:teams,id'],
        ], [
            'team_id.required' => 'Debes seleccionar un equipo.',
            'team_id.exists' => 'El equipo seleccionado no existe.',
        ]);

        if ($tournament->status !== 'open') {
            return back()->withErrors([
                'team_id' => 'El torneo no está abierto para inscripciones.',
            ]);
        }

        $team = auth()->user()
            ->ownedTeams()
            ->whereKey($validated['team_id'])
            ->first();

        if (! $team) {
            abort(403, 'Solo el capitán del equipo puede inscribirlo.');
        }

        if ($tournament->teams()->where('team_id', $team->id)->exists()) {
            return back()->withErrors([
                'team_id' => 'Este equipo ya está inscrito en el torneo.',
            ]);
        }

        if ($tournament->teams()->count() >= $tournament->max_teams) {
            return back()->withErrors([
                'team_id' => 'El torneo ha alcanzado el límite máximo de equipos.',
            ]);
        }

        $minRoster = (int) $tournament->getRule('participation.min_roster', 1);
        $maxRoster = (int) $tournament->getRule('participation.max_roster', 20);
        $memberCount = $team->members()->count();

        if ($memberCount < $minRoster || $memberCount > $maxRoster) {
            return back()->withErrors([
                'team_id' => "El equipo debe tener entre {$minRoster} y {$maxRoster} miembros para inscribirse (actualmente tiene {$memberCount}).",
            ]);
        }

        $tournament->teams()->attach($team->id);

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'team-enrolled');
    }

    /**
     * Withdraw a team from an open tournament (captain or organizer).
     */
    public function withdrawTeam(Tournament $tournament, Team $team): RedirectResponse
    {
        $userId = auth()->id();

        if ($userId !== $team->captain_id && $userId !== $tournament->organizer_id) {
            abort(403);
        }

        if ($tournament->status !== 'open') {
            return back()->withErrors([
                'tournament' => 'Solo se pueden retirar equipos mientras el torneo está abierto.',
            ]);
        }

        $tournament->teams()->detach($team->id);

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'team-withdrawn');
    }

    /**
     * Generate automatic fixtures for the tournament.
     */
    public function generateFixtures(Tournament $tournament): RedirectResponse
    {
        $this->authorize('generateFixtures', $tournament);

        if ($tournament->matches()->exists()) {
            return back()->withErrors([
                'fixtures' => 'Ya existen enfrentamientos generados para este torneo.',
            ]);
        }

        $teams = $tournament->teams()->get();

        if ($teams->count() < 2) {
            return back()->withErrors([
                'fixtures' => 'Se necesitan al menos 2 equipos inscritos para generar el calendario.',
            ]);
        }

        DB::transaction(function () use ($tournament, $teams) {
            $tournament->update(['status' => 'in_progress']);

            $teamIds = $teams->pluck('id')->shuffle()->values()->all();

            if ($tournament->format === 'league') {
                $this->generateLeagueFixtures($tournament, $teamIds);
            } else {
                $tournament->createKnockoutRound(1, $teamIds);
            }
        });

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'fixtures-generated');
    }

    /**
     * Store a manual match created by the organizer.
     */
    public function storeManualMatch(Request $request, Tournament $tournament): RedirectResponse
    {
        $this->authorize('manageMatches', $tournament);

        $validated = $request->validate([
            'home_team_id' => ['required', 'integer', 'exists:teams,id'],
            'away_team_id' => ['required', 'integer', 'exists:teams,id', 'different:home_team_id'],
            'round' => ['required', 'integer', 'min:1', 'max:100'],
            'scheduled_at' => ['nullable', 'date'],
        ], [
            'home_team_id.required' => 'El equipo local es obligatorio.',
            'away_team_id.required' => 'El equipo visitante es obligatorio.',
            'away_team_id.different' => 'Los equipos deben ser distintos.',
            'round.required' => 'La ronda es obligatoria.',
            'round.min' => 'La ronda debe ser al menos 1.',
            'scheduled_at.date' => 'La fecha programada no es válida.',
        ]);

        $enrolledCount = $tournament->teams()
            ->whereIn('teams.id', [$validated['home_team_id'], $validated['away_team_id']])
            ->count();

        if ($enrolledCount < 2) {
            return back()->withErrors([
                'home_team_id' => 'Ambos equipos deben estar inscritos en el torneo.',
            ])->withInput();
        }

        DB::transaction(function () use ($tournament, $validated) {
            $tournament->matches()->create([
                'home_team_id' => $validated['home_team_id'],
                'away_team_id' => $validated['away_team_id'],
                'round' => $validated['round'],
                'scheduled_at' => $validated['scheduled_at'] ?? null,
                'status' => 'pending',
            ]);

            if ($tournament->status === 'open') {
                $tournament->update(['status' => 'in_progress']);
            }
        });

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'match-created');
    }

    /**
     * Generate round-robin fixtures using the circle method.
     *
     * @param  array<int, int>  $teamIds
     */
    private function generateLeagueFixtures(Tournament $tournament, array $teamIds): void
    {
        if (count($teamIds) % 2 !== 0) {
            $teamIds[] = null;
        }

        $total = count($teamIds);
        $rounds = $total - 1;
        $half = (int) ($total / 2);

        for ($round = 1; $round <= $rounds; $round++) {
            for ($i = 0; $i < $half; $i++) {
                $home = $teamIds[$i];
                $away = $teamIds[$total - 1 - $i];

                if ($home !== null && $away !== null) {
                    $tournament->matches()->create([
                        'round' => $round,
                        'home_team_id' => $round % 2 === 0 ? $away : $home,
                        'away_team_id' => $round % 2 === 0 ? $home : $away,
                        'status' => 'pending',
                    ]);
                }
            }

            $last = array_pop($teamIds);
            array_splice($teamIds, 1, 0, [$last]);
        }
    }

    /**
     * Merge validated tournament settings with defaults, preserving explicit tiebreakers.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function mergeSettings(array $input): array
    {
        $defaults = Tournament::DEFAULT_SETTINGS;
        $tiebreakers = $input['scoring']['tiebreakers'] ?? null;

        $merged = array_replace_recursive($defaults, $input);

        if (is_array($tiebreakers) && $tiebreakers !== []) {
            $merged['scoring']['tiebreakers'] = array_values($tiebreakers);
        }

        return $merged;
    }
}
