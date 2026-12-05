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

            <!-- Bloque informativo de Torneos Activos -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex items-start gap-4">
                    <div class="h-10 w-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center font-bold shrink-0">
                        T
                    </div>
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900">Torneos Activos</h4>
                        <p class="mt-1 text-sm text-gray-600">
                            El módulo de competición, inscripciones y cuadros de torneos estará disponible en el <strong>Sprint 2</strong>. Mientras tanto, prepara tu equipo y completa tu roster.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
