<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $tournament->name }}
            </h2>
            <a href="{{ route('tournaments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                &larr; Volver a Torneos
            </a>
        </div>
    </x-slot>

    @php
        $statusMap = [
            'open' => ['Abierto', 'bg-emerald-100 text-emerald-800'],
            'in_progress' => ['En curso', 'bg-amber-100 text-amber-800'],
            'completed' => ['Finalizado', 'bg-gray-100 text-gray-700'],
        ];
        [$statusLabel, $statusClass] = $statusMap[$tournament->status] ?? [$tournament->status, 'bg-gray-100 text-gray-700'];
        $formatLabel = $tournament->format === 'league' ? 'Liguilla' : 'Eliminatoria';
        $isOrganizer = auth()->check() && auth()->id() === $tournament->organizer_id;
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('tournaments.partials.flash-messages')

            <!-- Cabecera del torneo -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-6">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                                {{ $formatLabel }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                                {{ $tournament->game }}
                            </span>
                        </div>

                        <h3 class="text-2xl font-bold text-gray-900">{{ $tournament->name }}</h3>

                        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-600">
                            <span>Organizador: <strong class="text-gray-900">{{ $tournament->organizer->name }}</strong></span>
                            <span>Fecha de inicio: <strong class="text-gray-900">{{ $tournament->start_date ? $tournament->start_date->format('d/m/Y') : 'Por definir' }}</strong></span>
                            <span>Equipos: <strong class="text-gray-900">{{ $tournament->teams->count() }} / {{ $tournament->max_teams }}</strong></span>
                        </div>

                        @if ($tournament->description)
                            <p class="text-sm text-gray-700 leading-relaxed max-w-3xl pt-1">
                                {{ $tournament->description }}
                            </p>
                        @endif
                    </div>

                    @can('delete', $tournament)
                        <div class="shrink-0">
                            <form method="POST" action="{{ route('tournaments.destroy', $tournament) }}" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este torneo? Se borrarán todos sus partidos.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                    Eliminar torneo
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>

            <!-- Panel del Organizador -->
            @can('update', $tournament)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 border-l-4 border-indigo-600" x-data="{ openManual: false }">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <h4 class="text-lg font-semibold text-gray-900">Panel del Organizador</h4>
                            <p class="text-sm text-gray-500">Gestiona el cuadro de enfrentamientos y el calendario de partidos.</p>
                        </div>

                        <div class="flex flex-wrap gap-3">
                            @if ($tournament->status === 'open' && $tournament->teams->count() >= 2 && $tournament->matches->isEmpty())
                                <form method="POST" action="{{ route('tournaments.fixtures', $tournament) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                                        Generar Cuadro / Calendario Automático
                                    </button>
                                </form>
                            @endif

                            @if ($tournament->teams->count() >= 2)
                                <button type="button" @click="openManual = !openManual" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                                    + Añadir partido manual
                                </button>
                            @endif
                        </div>
                    </div>

                    @if ($tournament->teams->count() >= 2)
                        <div x-show="openManual" x-cloak class="mt-6 pt-5 border-t border-gray-100">
                            <form method="POST" action="{{ route('tournaments.matches.store', $tournament) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                                @csrf

                                <div>
                                    <label for="home_team_id" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                                        Equipo Local
                                    </label>
                                    <select id="home_team_id" name="home_team_id" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        <option value="">Selecciona equipo...</option>
                                        @foreach ($tournament->teams as $team)
                                            <option value="{{ $team->id }}" @selected(old('home_team_id') == $team->id)>
                                                [{{ $team->tag }}] {{ $team->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="away_team_id" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                                        Equipo Visitante
                                    </label>
                                    <select id="away_team_id" name="away_team_id" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        <option value="">Selecciona equipo...</option>
                                        @foreach ($tournament->teams as $team)
                                            <option value="{{ $team->id }}" @selected(old('away_team_id') == $team->id)>
                                                [{{ $team->tag }}] {{ $team->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="round" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                                        {{ $tournament->format === 'league' ? 'Jornada' : 'Ronda' }}
                                    </label>
                                    <input id="round" name="round" type="number" min="1" max="100" value="{{ old('round', 1) }}" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                </div>

                                <div>
                                    <label for="scheduled_at" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                                        Fecha y hora (opcional)
                                    </label>
                                    <input id="scheduled_at" name="scheduled_at" type="datetime-local" value="{{ old('scheduled_at') }}" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                </div>

                                <div>
                                    <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-900 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 transition">
                                        Guardar Partido
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            @endcan

            <!-- Bloque de Inscripción y Equipos Inscritos -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900">
                            Equipos Inscritos ({{ $tournament->teams->count() }} / {{ $tournament->max_teams }})
                        </h4>
                        <p class="text-sm text-gray-500">
                            @if ($tournament->status === 'open')
                                Las inscripciones están abiertas para capitanes de equipo.
                            @else
                                Inscripciones cerradas.
                            @endif
                        </p>
                    </div>

                    @if ($tournament->status === 'open')
                        @auth
                            @if ($tournament->teams->count() < $tournament->max_teams && $eligibleTeams->isNotEmpty())
                                <form method="POST" action="{{ route('tournaments.enroll', $tournament) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="team_id" required class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        <option value="">Inscribir mi equipo...</option>
                                        @foreach ($eligibleTeams as $eligibleTeam)
                                            <option value="{{ $eligibleTeam->id }}">[{{ $eligibleTeam->tag }}] {{ $eligibleTeam->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-700 transition">
                                        Inscribir
                                    </button>
                                </form>
                            @elseif ($tournament->teams->count() >= $tournament->max_teams)
                                <span class="inline-flex items-center px-3 py-1.5 rounded-md bg-gray-100 text-gray-600 text-xs font-semibold">
                                    Cupo completo
                                </span>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                Inicia sesión para inscribir un equipo &rarr;
                            </a>
                        @endauth
                    @endif
                </div>

                @if ($tournament->teams->isEmpty())
                    <p class="text-sm text-gray-500 italic">Todavía no hay equipos inscritos en este torneo.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach ($tournament->teams as $team)
                            <div class="flex items-center justify-between gap-3 p-3.5 border border-gray-200 rounded-lg">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($team->logo)
                                        <img src="{{ Storage::url($team->logo) }}" alt="{{ $team->name }}" class="h-10 w-10 rounded-lg object-cover border border-gray-200 shrink-0">
                                    @else
                                        <div class="h-10 w-10 rounded-lg bg-gray-900 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                            [{{ $team->tag }}]
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        @auth
                                            <a href="{{ route('teams.show', $team) }}" class="font-semibold text-sm text-gray-900 hover:text-indigo-600 truncate block">
                                                {{ $team->name }}
                                            </a>
                                        @else
                                            <p class="font-semibold text-sm text-gray-900 truncate">{{ $team->name }}</p>
                                        @endauth
                                        <p class="text-xs text-gray-500 truncate">Cap: {{ $team->captain->name }}</p>
                                    </div>
                                </div>

                                @if ($tournament->status === 'open' && auth()->check() && (auth()->id() === $team->captain_id || $isOrganizer))
                                    <form method="POST" action="{{ route('tournaments.withdraw', [$tournament, $team]) }}" onsubmit="return confirm('¿Retirar a {{ $team->name }} del torneo?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800 shrink-0">
                                            Retirar
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Tabla de Clasificación (solo Liguilla) -->
            @if ($tournament->format === 'league')
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Tabla de Clasificación</h4>

                    @if ($standings->isEmpty())
                        <p class="text-sm text-gray-500 italic">Inscribe equipos para visualizar la clasificación.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Pos</th>
                                        <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Equipo</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">PJ</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">G</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">E</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">P</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">GF</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">GC</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">DG</th>
                                        <th scope="col" class="px-3 py-3 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">PTS</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    @foreach ($standings as $index => $row)
                                        <tr class="hover:bg-gray-50/70">
                                            <td class="px-3 py-3 font-semibold text-gray-700">{{ $index + 1 }}</td>
                                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">
                                                <span class="text-xs font-bold text-indigo-600 mr-1">[{{ $row['team']->tag }}]</span>
                                                {{ $row['team']->name }}
                                            </td>
                                            <td class="px-3 py-3 text-center text-gray-600">{{ $row['pj'] }}</td>
                                            <td class="px-3 py-3 text-center text-gray-600">{{ $row['g'] }}</td>
                                            <td class="px-3 py-3 text-center text-gray-600">{{ $row['e'] }}</td>
                                            <td class="px-3 py-3 text-center text-gray-600">{{ $row['p'] }}</td>
                                            <td class="px-3 py-3 text-center text-gray-600">{{ $row['gf'] }}</td>
                                            <td class="px-3 py-3 text-center text-gray-600">{{ $row['gc'] }}</td>
                                            <td class="px-3 py-3 text-center text-gray-600">
                                                {{ $row['dg'] > 0 ? '+' . $row['dg'] : $row['dg'] }}
                                            </td>
                                            <td class="px-3 py-3 text-center font-bold text-gray-900">{{ $row['pts'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Calendario / Cuadro de Enfrentamientos -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-6">
                <h4 class="text-lg font-semibold text-gray-900">
                    {{ $tournament->format === 'league' ? 'Calendario de Jornadas' : 'Cuadro de Enfrentamientos' }}
                </h4>

                @if ($matchesByRound->isEmpty())
                    <div class="text-center py-8 border-2 border-dashed border-gray-200 rounded-lg">
                        <p class="text-sm text-gray-500">Todavía no se han generado partidos para este torneo.</p>
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach ($matchesByRound as $round => $roundMatches)
                            <div class="space-y-3">
                                <h5 class="text-sm font-bold uppercase tracking-wider text-indigo-700 border-b border-gray-200 pb-2">
                                    {{ $tournament->format === 'league' ? "Jornada {$round}" : "Ronda {$round}" }}
                                </h5>

                                <div class="space-y-3">
                                    @foreach ($roundMatches as $match)
                                        @php
                                            $canReport = $match->away_team_id !== null
                                                && auth()->check()
                                                && (
                                                    $isOrganizer
                                                    || auth()->id() === $match->homeTeam?->captain_id
                                                    || auth()->id() === $match->awayTeam?->captain_id
                                                );
                                        @endphp

                                        <div class="border border-gray-200 rounded-lg p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                            <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1 min-w-0">
                                                <!-- Estado y fecha -->
                                                <div class="flex items-center gap-2 shrink-0">
                                                    @if ($match->status === 'completed')
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                            Finalizado
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                                            Pendiente
                                                        </span>
                                                    @endif

                                                    @if ($match->scheduled_at)
                                                        <span class="text-xs text-gray-500">
                                                            {{ $match->scheduled_at->format('d/m/Y H:i') }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <!-- Equipos y marcador -->
                                                <div class="flex items-center gap-3 flex-wrap text-sm">
                                                    <span class="font-semibold text-gray-900">
                                                        @if ($match->homeTeam)
                                                            <span class="text-indigo-600">[{{ $match->homeTeam->tag }}]</span> {{ $match->homeTeam->name }}
                                                        @else
                                                            Por definir
                                                        @endif
                                                    </span>

                                                    <span class="px-2.5 py-1 rounded bg-gray-100 font-bold text-gray-900 text-xs">
                                                        @if ($match->away_team_id === null)
                                                            BYE
                                                        @elseif ($match->home_score !== null && $match->away_score !== null)
                                                            {{ $match->home_score }} - {{ $match->away_score }}
                                                        @else
                                                            vs
                                                        @endif
                                                    </span>

                                                    <span class="font-semibold text-gray-900">
                                                        @if ($match->awayTeam)
                                                            <span class="text-indigo-600">[{{ $match->awayTeam->tag }}]</span> {{ $match->awayTeam->name }}
                                                        @else
                                                            <span class="text-gray-500 italic">Pase directo / BYE</span>
                                                        @endif
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Reporte de Resultados (HU-07) -->
                                            @if ($canReport)
                                                <form method="POST" action="{{ route('matches.score', $match) }}" class="flex items-center gap-2 shrink-0">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input
                                                        type="number"
                                                        name="home_score"
                                                        min="0"
                                                        max="999"
                                                        value="{{ $match->home_score ?? 0 }}"
                                                        aria-label="Marcador local"
                                                        required
                                                        class="w-16 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm text-center"
                                                    >
                                                    <span class="text-gray-400 font-bold">-</span>
                                                    <input
                                                        type="number"
                                                        name="away_score"
                                                        min="0"
                                                        max="999"
                                                        value="{{ $match->away_score ?? 0 }}"
                                                        aria-label="Marcador visitante"
                                                        required
                                                        class="w-16 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm text-center"
                                                    >
                                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                                                        Guardar
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
