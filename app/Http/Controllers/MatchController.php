<?php

namespace App\Http\Controllers;

use App\Models\Tournament;
use App\Models\TournamentMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MatchController extends Controller
{
    /**
     * Report the score for a match and handle validation/advancement.
     */
    public function reportScore(Request $request, TournamentMatch $match): RedirectResponse
    {
        $match->load(['tournament', 'homeTeam', 'awayTeam']);
        $tournament = $match->tournament;
        $user = auth()->user();

        $isOrganizer = $user->id === $tournament->organizer_id;
        $isHomeCaptain = $user->id === $match->homeTeam?->captain_id;
        $isAwayCaptain = $user->id === $match->awayTeam?->captain_id;

        if (! $isOrganizer && ! $isHomeCaptain && ! $isAwayCaptain) {
            abort(403, 'No tienes permiso para registrar el marcador de este partido.');
        }

        if ($match->away_team_id === null) {
            return back()->withErrors([
                'score' => 'No se puede registrar marcador en un partido con pase directo (BYE).',
            ]);
        }

        $validationMode = (string) $tournament->getRule('validation.mode', 'direct');
        $evidenceRule = ($validationMode === 'screenshot_required' && ! $isOrganizer)
            ? ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072']
            : ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'];

        $validated = $request->validate([
            'home_score' => ['required', 'integer', 'min:0', 'max:999'],
            'away_score' => ['required', 'integer', 'min:0', 'max:999'],
            'games' => ['nullable', 'array'],
            'games.*.home' => ['nullable', 'integer', 'min:0', 'max:999'],
            'games.*.away' => ['nullable', 'integer', 'min:0', 'max:999'],
            'evidence' => $evidenceRule,
        ], [
            'home_score.required' => 'El marcador local es obligatorio.',
            'home_score.integer' => 'El marcador local debe ser un número entero.',
            'home_score.min' => 'El marcador local no puede ser negativo.',
            'away_score.required' => 'El marcador visitante es obligatorio.',
            'away_score.integer' => 'El marcador visitante debe ser un número entero.',
            'away_score.min' => 'El marcador visitante no puede ser negativo.',
            'evidence.required' => 'Es obligatorio adjuntar una captura de pantalla como evidencia.',
            'evidence.image' => 'La evidencia debe ser una imagen válida.',
            'evidence.mimes' => 'La evidencia debe estar en formato jpg, jpeg, png o webp.',
            'evidence.max' => 'La imagen de evidencia no puede superar los 3 MB.',
        ]);

        $homeScore = (int) $validated['home_score'];
        $awayScore = (int) $validated['away_score'];

        if ($tournament->format === 'knockout' && $homeScore === $awayScore) {
            return back()->withErrors([
                'away_score' => 'En formato eliminatoria no se permiten empates.',
            ])->withInput();
        }

        $seriesFormat = $tournament->getSeriesFormatForMatch($match);
        if (! $this->isScoreCoherentWithSeries($seriesFormat, $homeScore, $awayScore)) {
            return back()->withErrors([
                'home_score' => "El marcador global no es coherente con el formato de serie ({$seriesFormat}).",
            ])->withInput();
        }

        $details = $match->details;
        if (! empty($validated['games'])) {
            $filteredGames = collect($validated['games'])
                ->filter(fn (array $game): bool => isset($game['home'], $game['away']) && $game['home'] !== '' && $game['away'] !== '')
                ->map(fn (array $game): array => [
                    'home' => (int) $game['home'],
                    'away' => (int) $game['away'],
                ])
                ->values()
                ->all();

            if ($filteredGames !== []) {
                $details = ['games' => $filteredGames];
            }
        }

        $evidencePath = $match->evidence_path;
        if ($request->hasFile('evidence')) {
            $evidencePath = $request->file('evidence')->store('evidences', 'public');
        }

        $requiresCrossConfirmation = $validationMode === 'cross_confirmation' && ! $isOrganizer;
        $reportedByTeamId = $isOrganizer
            ? null
            : ($isHomeCaptain ? $match->home_team_id : $match->away_team_id);

        DB::transaction(function () use (
            $match,
            $tournament,
            $homeScore,
            $awayScore,
            $details,
            $evidencePath,
            $reportedByTeamId,
            $requiresCrossConfirmation
        ) {
            $winnerTeamId = null;
            if ($homeScore > $awayScore) {
                $winnerTeamId = $match->home_team_id;
            } elseif ($awayScore > $homeScore) {
                $winnerTeamId = $match->away_team_id;
            }

            $match->update([
                'home_score' => $homeScore,
                'away_score' => $awayScore,
                'winner_team_id' => $winnerTeamId,
                'details' => $details,
                'evidence_path' => $evidencePath,
                'reported_by_team_id' => $reportedByTeamId,
                'confirmation_status' => $requiresCrossConfirmation ? 'pending_confirmation' : 'approved',
                'status' => 'completed',
            ]);

            if (! $requiresCrossConfirmation) {
                $this->advanceTournamentIfReady($tournament, $match);
            }
        });

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', $requiresCrossConfirmation ? 'score-pending-confirmation' : 'score-reported');
    }

    /**
     * Confirm a pending match score by the organizer or rival team captain.
     */
    public function confirmScore(TournamentMatch $match): RedirectResponse
    {
        $match->load(['tournament', 'homeTeam', 'awayTeam']);
        $tournament = $match->tournament;
        $user = auth()->user();

        if ($match->confirmation_status !== 'pending_confirmation') {
            return redirect()
                ->route('tournaments.show', $tournament)
                ->with('status', 'score-already-confirmed');
        }

        $isOrganizer = $user->id === $tournament->organizer_id;
        $rivalTeamId = $match->reported_by_team_id === $match->home_team_id
            ? $match->away_team_id
            : $match->home_team_id;
        $rivalCaptainId = $rivalTeamId === $match->home_team_id
            ? $match->homeTeam?->captain_id
            : $match->awayTeam?->captain_id;

        if (! $isOrganizer && $user->id !== $rivalCaptainId) {
            abort(403, 'Solo el organizador o el capitán del equipo rival pueden confirmar este marcador.');
        }

        DB::transaction(function () use ($match, $tournament) {
            $match->update([
                'confirmation_status' => 'approved',
            ]);

            $this->advanceTournamentIfReady($tournament, $match);
        });

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'score-confirmed');
    }

    /**
     * Validate that the global score matches the expected series format.
     */
    private function isScoreCoherentWithSeries(string $seriesFormat, int $homeScore, int $awayScore): bool
    {
        $max = max($homeScore, $awayScore);
        $min = min($homeScore, $awayScore);

        return match ($seriesFormat) {
            'bo1' => $max <= 1 && ($homeScore + $awayScore) <= 1,
            'bo2' => ($homeScore + $awayScore) <= 2,
            'bo3' => $max === 2 && $min <= 1,
            'bo5' => $max === 3 && $min <= 2,
            'bo7' => $max === 4 && $min <= 3,
            default => true,
        };
    }

    /**
     * Advance knockout rounds or complete the tournament when all round/tournament matches are approved.
     */
    private function advanceTournamentIfReady(Tournament $tournament, TournamentMatch $match): void
    {
        $hasPendingInRound = $tournament->matches()
            ->where('round', $match->round)
            ->where(function ($query) {
                $query->where('status', '!=', 'completed')
                    ->orWhere('confirmation_status', '!=', 'approved');
            })
            ->exists();

        if ($hasPendingInRound) {
            return;
        }

        if ($tournament->format === 'knockout') {
            $winners = $tournament->matches()
                ->where('round', $match->round)
                ->orderBy('id')
                ->pluck('winner_team_id')
                ->filter()
                ->values()
                ->all();

            if (count($winners) === 1) {
                $tournament->update(['status' => 'completed']);
            } elseif (count($winners) >= 2) {
                $nextRound = $match->round + 1;

                if (! $tournament->matches()->where('round', $nextRound)->exists()) {
                    $tournament->createKnockoutRound($nextRound, $winners);
                }
            }
        } else {
            $hasPendingInTournament = $tournament->matches()
                ->where(function ($query) {
                    $query->where('status', '!=', 'completed')
                        ->orWhere('confirmation_status', '!=', 'approved');
                })
                ->exists();

            if (! $hasPendingInTournament) {
                $tournament->update(['status' => 'completed']);
            }
        }
    }
}
