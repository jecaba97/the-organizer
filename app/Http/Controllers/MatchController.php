<?php

namespace App\Http\Controllers;

use App\Models\TournamentMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MatchController extends Controller
{
    /**
     * Report the score for a match and handle round/tournament advancement.
     */
    public function reportScore(Request $request, TournamentMatch $match): RedirectResponse
    {
        $match->load(['tournament', 'homeTeam', 'awayTeam']);
        $tournament = $match->tournament;
        $user = auth()->user();

        $isAuthorized = $user->id === $tournament->organizer_id
            || $user->id === $match->homeTeam?->captain_id
            || $user->id === $match->awayTeam?->captain_id;

        if (! $isAuthorized) {
            abort(403, 'No tienes permiso para registrar el marcador de este partido.');
        }

        if ($match->away_team_id === null) {
            return back()->withErrors([
                'score' => 'No se puede registrar marcador en un partido con pase directo (BYE).',
            ]);
        }

        $validated = $request->validate([
            'home_score' => ['required', 'integer', 'min:0', 'max:999'],
            'away_score' => ['required', 'integer', 'min:0', 'max:999'],
        ], [
            'home_score.required' => 'El marcador local es obligatorio.',
            'home_score.integer' => 'El marcador local debe ser un número entero.',
            'home_score.min' => 'El marcador local no puede ser negativo.',
            'away_score.required' => 'El marcador visitante es obligatorio.',
            'away_score.integer' => 'El marcador visitante debe ser un número entero.',
            'away_score.min' => 'El marcador visitante no puede ser negativo.',
        ]);

        $homeScore = (int) $validated['home_score'];
        $awayScore = (int) $validated['away_score'];

        if ($tournament->format === 'knockout' && $homeScore === $awayScore) {
            return back()->withErrors([
                'away_score' => 'En formato eliminatoria no se permiten empates.',
            ])->withInput();
        }

        DB::transaction(function () use ($match, $tournament, $homeScore, $awayScore) {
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
                'status' => 'completed',
            ]);

            $hasPendingInRound = $tournament->matches()
                ->where('round', $match->round)
                ->where('status', '!=', 'completed')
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
                    ->where('status', '!=', 'completed')
                    ->exists();

                if (! $hasPendingInTournament) {
                    $tournament->update(['status' => 'completed']);
                }
            }
        });

        return redirect()
            ->route('tournaments.show', $tournament)
            ->with('status', 'score-reported');
    }
}
