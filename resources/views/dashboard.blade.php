<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Panel Principal') }}
        </h2>
    </x-slot>

    @php
        $user = auth()->user();
        $ownedTeamsCount = $user->ownedTeams()->count();
        $myTeams = $user->teams()->withCount('members')->get();
        $participatingTournaments = $user->participatingTournaments();
        $organizedTournaments = $user->organizedTournaments()->withCount('teams')->latest()->get();
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Cabecera de bienvenida y acciones rápidas -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div>
                        <h3 class="text-2xl font-bold text-gray-900">
                            ¡Bienvenido, {{ $user->name }}!
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Gestiona tus equipos, coordina tu roster y prepárate para competir en TheOrganizer.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('teams.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                            + Crear Equipo
                        </a>
                        <a href="{{ route('teams.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                            Explorar Equipos
                        </a>
                        <a href="{{ route('profile.edit') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                            Editar Perfil
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tarjetas de resumen -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-l-4 border-indigo-600">
                    <p class="text-sm font-medium text-gray-500">Equipos que capitaneo</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ $ownedTeamsCount }}</p>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-l-4 border-emerald-500">
                    <p class="text-sm font-medium text-gray-500">Equipos en los que participo</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ $myTeams->count() }}</p>
                </div>
            </div>

            <!-- Listado rápido de Mis Equipos -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-lg font-semibold text-gray-900">Mis Equipos</h4>
                    <a href="{{ route('teams.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                        Ver todos &rarr;
                    </a>
                </div>

                @if ($myTeams->isEmpty())
                    <div class="text-center py-8 border-2 border-dashed border-gray-200 rounded-lg">
                        <p class="text-gray-600 text-sm">Todavía no perteneces a ningún equipo.</p>
                        <div class="mt-4 flex justify-center gap-3">
                            <a href="{{ route('teams.create') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                Crea tu primer equipo
                            </a>
                            <span class="text-gray-300">|</span>
                            <a href="{{ route('teams.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">
                                Explora los equipos existentes
                            </a>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($myTeams as $team)
                            <a href="{{ route('teams.show', $team) }}" class="flex items-center gap-4 p-4 border border-gray-200 rounded-lg hover:border-indigo-300 hover:bg-indigo-50/30 transition">
                                @if ($team->logo)
                                    <img src="{{ Storage::url($team->logo) }}" alt="{{ $team->name }}" class="h-12 w-12 rounded-lg object-cover border border-gray-200 shrink-0">
                                @else
                                    <div class="h-12 w-12 rounded-lg bg-gray-900 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                        [{{ $team->tag }}]
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-gray-900 truncate">{{ $team->name }}</p>
                                    <div class="mt-1 flex items-center gap-2 text-xs">
                                        @if ($team->pivot->role === 'captain')
                                            <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-medium">Capitán</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-700 font-medium">Miembro</span>
                                        @endif
                                        <span class="text-gray-500">{{ $team->members_count }} miembros</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Torneos en los que Participo -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-lg font-semibold text-gray-900">Torneos en los que Participo</h4>
                    <a href="{{ route('tournaments.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                        Explorar torneos &rarr;
                    </a>
                </div>

                @if ($participatingTournaments->isEmpty())
                    <div class="text-center py-8 border-2 border-dashed border-gray-200 rounded-lg">
                        <p class="text-gray-600 text-sm">Ninguno de tus equipos está inscrito todavía en torneos de otros organizadores.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($participatingTournaments as $tournament)
                            @php
                                $statusMap = [
                                    'open' => ['Abierto', 'bg-emerald-100 text-emerald-800'],
                                    'in_progress' => ['En curso', 'bg-amber-100 text-amber-800'],
                                    'completed' => ['Finalizado', 'bg-gray-100 text-gray-700'],
                                ];
                                [$statusLabel, $statusClass] = $statusMap[$tournament->status] ?? [$tournament->status, 'bg-gray-100 text-gray-700'];
                                $formatLabel = $tournament->format === 'league' ? 'Liguilla' : 'Eliminatoria';
                            @endphp
                            <a href="{{ route('tournaments.show', $tournament) }}" class="block p-4 border border-gray-200 rounded-lg hover:border-indigo-300 hover:bg-indigo-50/30 transition">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                    <span class="text-xs font-medium text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-full">
                                        {{ $formatLabel }}
                                    </span>
                                </div>
                                <h5 class="font-semibold text-gray-900 truncate">{{ $tournament->name }}</h5>
                                <p class="text-xs text-gray-500 mt-1">{{ $tournament->game }}</p>
                                <div class="mt-3 flex flex-wrap items-center gap-1.5 pt-2 border-t border-gray-100">
                                    @foreach ($tournament->teams as $participatingTeam)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-gray-100 text-gray-800">
                                            [{{ $participatingTeam->tag }}] {{ $participatingTeam->name }}
                                        </span>
                                    @endforeach
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Torneos Organizados -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900">Torneos Organizados</h4>
                        <p class="text-sm text-gray-500">Competiciones que administras actualmente.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('tournaments.create') }}" class="inline-flex items-center px-3 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                            + Crear Torneo
                        </a>
                        <a href="{{ route('tournaments.index') }}" class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                            Explorar Torneos
                        </a>
                    </div>
                </div>

                @if ($organizedTournaments->isEmpty())
                    <div class="text-center py-8 border-2 border-dashed border-gray-200 rounded-lg">
                        <p class="text-gray-600 text-sm">Aún no has creado ningún torneo.</p>
                        <div class="mt-4 flex justify-center gap-3">
                            <a href="{{ route('tournaments.create') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">
                                + Crear Torneo
                            </a>
                            <span class="text-gray-300">|</span>
                            <a href="{{ route('tournaments.index') }}" class="text-sm font-semibold text-gray-600 hover:text-gray-800">
                                Explorar Torneos
                            </a>
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($organizedTournaments as $tournament)
                            @php
                                $statusMap = [
                                    'open' => ['Abierto', 'bg-emerald-100 text-emerald-800'],
                                    'in_progress' => ['En curso', 'bg-amber-100 text-amber-800'],
                                    'completed' => ['Finalizado', 'bg-gray-100 text-gray-700'],
                                ];
                                [$statusLabel, $statusClass] = $statusMap[$tournament->status] ?? [$tournament->status, 'bg-gray-100 text-gray-700'];
                                $formatLabel = $tournament->format === 'league' ? 'Liguilla' : 'Eliminatoria';
                            @endphp
                            <a href="{{ route('tournaments.show', $tournament) }}" class="block p-4 border border-gray-200 rounded-lg hover:border-indigo-300 hover:bg-indigo-50/30 transition">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                    <span class="text-xs font-medium text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-full">
                                        {{ $formatLabel }}
                                    </span>
                                </div>
                                <h5 class="font-semibold text-gray-900 truncate">{{ $tournament->name }}</h5>
                                <p class="text-xs text-gray-500 mt-1">{{ $tournament->game }}</p>
                                <div class="mt-3 flex items-center justify-between text-xs text-gray-500 pt-2 border-t border-gray-100">
                                    <span>{{ $tournament->teams_count }} / {{ $tournament->max_teams }} equipos</span>
                                    @if ($tournament->start_date)
                                        <span>{{ $tournament->start_date->format('d/m/Y') }}</span>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
