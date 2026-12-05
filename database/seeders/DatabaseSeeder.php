<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $demo = User::factory()->create([
            'name' => 'Carlos Organizador',
            'email' => 'demo@theorganizer.es',
            'password' => $password,
        ]);

        $fulano = User::factory()->create([
            'name' => 'Fulano Fulanez',
            'email' => 'fulanofulanez@theorganizer.com',
            'password' => $password,
        ]);

        $playersData = [
            ['name' => 'Lucía Fernández', 'email' => 'lucia@theorganizer.es'],
            ['name' => 'Javier Morales', 'email' => 'javier@theorganizer.es'],
            ['name' => 'Elena Navarro', 'email' => 'elena@theorganizer.es'],
            ['name' => 'Alejandro Ruiz', 'email' => 'alejandro@theorganizer.es'],
            ['name' => 'Sofía Serrano', 'email' => 'sofia@theorganizer.es'],
            ['name' => 'Diego Castillo', 'email' => 'diego@theorganizer.es'],
            ['name' => 'Marta Ortega', 'email' => 'marta@theorganizer.es'],
            ['name' => 'Pablo Domínguez', 'email' => 'pablo@theorganizer.es'],
        ];

        $players = collect($playersData)->map(
            fn (array $data) => User::factory()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $password,
            ])
        );

        $teamsConfig = [
            [
                'name' => 'Madrid Titans',
                'tag' => 'MAD',
                'description' => 'Escuadra madrileña enfocada en torneos competitivos de fin de semana y ligas nacionales.',
                'captain' => $demo,
                'members' => [$players[0], $players[1], $players[2]],
            ],
            [
                'name' => 'Valencia Vortex',
                'tag' => 'VLC',
                'description' => 'Equipo valenciano con estilo agresivo y entrenamientos diarios en formato 5v5.',
                'captain' => $players[3],
                'members' => [$players[4], $players[5], $players[6]],
            ],
            [
                'name' => 'Nordic Wolves',
                'tag' => 'NRD',
                'description' => 'Roster táctico especializado en coordinación de objetivos y torneos eliminatorios.',
                'captain' => $players[4],
                'members' => [$players[7], $players[0]],
            ],
            [
                'name' => 'Pixel Legends',
                'tag' => 'PXL',
                'description' => 'Comunidad competitiva nacida en Sevilla abierta a nuevos talentos del circuito amateur.',
                'captain' => $players[5],
                'members' => [$demo, $players[2], $players[6], $players[7]],
            ],
            [
                'name' => 'Cojos Sin Remedio',
                'tag' => 'CSR',
                'description' => 'Escuadra liderada por Fulano Fulanez, experta en remontadas imposibles y buen humor.',
                'captain' => $fulano,
                'members' => [$players[0], $players[1]],
            ],
            [
                'name' => 'Toboganes De Piojos',
                'tag' => 'TDP',
                'description' => 'Equipo veterano capitaneado por Carlos Organizador para torneos de fin de semana.',
                'captain' => $demo,
                'members' => [$players[3], $players[4]],
            ],
        ];

        $teams = collect();

        foreach ($teamsConfig as $config) {
            $team = Team::create([
                'name' => $config['name'],
                'tag' => $config['tag'],
                'description' => $config['description'],
                'captain_id' => $config['captain']->id,
            ]);

            $team->members()->attach($config['captain']->id, ['role' => 'captain']);

            foreach ($config['members'] as $member) {
                $team->members()->attach($member->id, ['role' => 'member']);
            }

            $teams->push($team);
        }

        // Torneo 1: Liguilla en curso con jornadas jugadas y pendientes
        $valorantLeague = Tournament::create([
            'name' => 'Copa Primavera Valorant',
            'game' => 'Valorant',
            'description' => 'Liga oficial de primavera en formato todos contra todos (BO1/rondas). Los tres puntos por victoria deciden al campeón.',
            'format' => 'league',
            'max_teams' => 4,
            'status' => 'in_progress',
            'start_date' => now()->subDays(7)->toDateString(),
            'organizer_id' => $demo->id,
            'settings' => [
                'series' => ['group_stage' => 'bo1', 'knockout' => 'bo3', 'final' => 'bo5'],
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
                'participation' => ['min_roster' => 1, 'max_roster' => 10, 'visibility' => 'public'],
                'validation' => ['mode' => 'direct'],
            ],
        ]);
        $valorantLeague->teams()->attach($teams->take(4)->pluck('id')->all());

        // Jornada 1 (finalizada)
        TournamentMatch::create([
            'tournament_id' => $valorantLeague->id,
            'round' => 1,
            'home_team_id' => $teams[0]->id,
            'away_team_id' => $teams[1]->id,
            'home_score' => 13,
            'away_score' => 9,
            'winner_team_id' => $teams[0]->id,
            'status' => 'completed',
            'confirmation_status' => 'approved',
            'details' => ['games' => [['home' => 13, 'away' => 9]]],
            'scheduled_at' => now()->subDays(6)->setTime(19, 0),
        ]);
        TournamentMatch::create([
            'tournament_id' => $valorantLeague->id,
            'round' => 1,
            'home_team_id' => $teams[2]->id,
            'away_team_id' => $teams[3]->id,
            'home_score' => 11,
            'away_score' => 11,
            'winner_team_id' => null,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(6)->setTime(20, 30),
        ]);

        // Jornada 2 (finalizada)
        TournamentMatch::create([
            'tournament_id' => $valorantLeague->id,
            'round' => 2,
            'home_team_id' => $teams[1]->id,
            'away_team_id' => $teams[2]->id,
            'home_score' => 13,
            'away_score' => 7,
            'winner_team_id' => $teams[1]->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(3)->setTime(19, 0),
        ]);
        TournamentMatch::create([
            'tournament_id' => $valorantLeague->id,
            'round' => 2,
            'home_team_id' => $teams[3]->id,
            'away_team_id' => $teams[0]->id,
            'home_score' => 8,
            'away_score' => 13,
            'winner_team_id' => $teams[0]->id,
            'status' => 'completed',
            'scheduled_at' => now()->subDays(3)->setTime(20, 30),
        ]);

        // Jornada 3 (pendiente)
        TournamentMatch::create([
            'tournament_id' => $valorantLeague->id,
            'round' => 3,
            'home_team_id' => $teams[0]->id,
            'away_team_id' => $teams[2]->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2)->setTime(19, 0),
        ]);
        TournamentMatch::create([
            'tournament_id' => $valorantLeague->id,
            'round' => 3,
            'home_team_id' => $teams[1]->id,
            'away_team_id' => $teams[3]->id,
            'status' => 'pending',
            'scheduled_at' => now()->addDays(2)->setTime(20, 30),
        ]);

        // Torneo 2: Eliminatoria en curso con confirmación cruzada (un partido aprobado y uno pendiente de confirmación)
        $lolKnockout = Tournament::create([
            'name' => 'Torneo Relámpago LoL 5v5',
            'game' => 'League of Legends',
            'description' => 'Torneo de eliminación directa al mejor de 3 mapas en la Grieta del Invocador con confirmación cruzada.',
            'format' => 'knockout',
            'max_teams' => 4,
            'status' => 'in_progress',
            'start_date' => now()->subDays(1)->toDateString(),
            'organizer_id' => $players[3]->id,
            'settings' => [
                'series' => ['group_stage' => 'bo1', 'knockout' => 'bo3', 'final' => 'bo5'],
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
                'participation' => ['min_roster' => 2, 'max_roster' => 10, 'visibility' => 'public'],
                'validation' => ['mode' => 'cross_confirmation'],
            ],
        ]);
        $lolKnockout->teams()->attach($teams->take(4)->pluck('id')->all());

        TournamentMatch::create([
            'tournament_id' => $lolKnockout->id,
            'round' => 1,
            'home_team_id' => $teams[0]->id,
            'away_team_id' => $teams[3]->id,
            'home_score' => 2,
            'away_score' => 1,
            'winner_team_id' => $teams[0]->id,
            'status' => 'completed',
            'confirmation_status' => 'approved',
            'reported_by_team_id' => $teams[0]->id,
            'details' => [
                'games' => [
                    ['home' => 1, 'away' => 0],
                    ['home' => 0, 'away' => 1],
                    ['home' => 1, 'away' => 0],
                ],
            ],
            'scheduled_at' => now()->subHours(4),
        ]);
        TournamentMatch::create([
            'tournament_id' => $lolKnockout->id,
            'round' => 1,
            'home_team_id' => $teams[1]->id,
            'away_team_id' => $teams[2]->id,
            'home_score' => 2,
            'away_score' => 0,
            'winner_team_id' => $teams[1]->id,
            'status' => 'completed',
            'confirmation_status' => 'pending_confirmation',
            'reported_by_team_id' => $teams[1]->id,
            'details' => [
                'games' => [
                    ['home' => 1, 'away' => 0],
                    ['home' => 1, 'away' => 0],
                ],
            ],
            'scheduled_at' => now()->subHours(1),
        ]);

        // Torneo 3: Inscripciones abiertas con puntuación por series y captura obligatoria
        $futbolOpen = Tournament::create([
            'name' => 'Liga Nocturna Fútbol 7',
            'game' => 'Fútbol 7',
            'description' => 'Competición semanal en horario nocturno. Abierta a equipos amateurs de toda la comunidad.',
            'format' => 'league',
            'max_teams' => 8,
            'status' => 'open',
            'start_date' => now()->addDays(10)->toDateString(),
            'organizer_id' => $demo->id,
            'settings' => [
                'series' => ['group_stage' => 'bo3', 'knockout' => 'bo3', 'final' => 'bo5'],
                'scoring' => [
                    'win' => 3,
                    'draw' => 1,
                    'loss' => 0,
                    'series_scoring' => true,
                    'series_clean_win' => 3,
                    'series_close_win' => 2,
                    'series_close_loss' => 1,
                    'series_clean_loss' => 0,
                    'tiebreakers' => ['head_to_head', 'goal_difference', 'fewest_losses'],
                ],
                'participation' => ['min_roster' => 2, 'max_roster' => 12, 'visibility' => 'public'],
                'validation' => ['mode' => 'screenshot_required'],
            ],
        ]);
        $futbolOpen->teams()->attach([$teams[1]->id, $teams[2]->id, $teams[4]->id, $teams[5]->id]);
    }
}
