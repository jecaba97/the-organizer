<?php

namespace Database\Seeders;

use App\Models\Team;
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
        ];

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
        }
    }
}
