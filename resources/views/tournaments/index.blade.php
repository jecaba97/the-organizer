<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Torneos') }}
            </h2>
            @auth
                <a href="{{ route('tournaments.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                    + Crear Torneo
                </a>
            @endauth
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('tournaments.partials.flash-messages')

            <!-- Búsqueda y filtros -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('tournaments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div class="lg:col-span-2">
                        <label for="search" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                            Buscar torneo o juego
                        </label>
                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ $search }}"
                            placeholder="Ej: Valorant, Primavera, LoL..."
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        >
                    </div>

                    <div>
                        <label for="format" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                            Formato
                        </label>
                        <select id="format" name="format" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="">Todos</option>
                            <option value="league" @selected($format === 'league')>Liguilla</option>
                            <option value="knockout" @selected($format === 'knockout')>Eliminatoria</option>
                        </select>
                    </div>

                    <div>
                        <label for="status" class="block text-xs font-semibold text-gray-600 uppercase tracking-wider mb-1">
                            Estado
                        </label>
                        <select id="status" name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="">Todos</option>
                            <option value="open" @selected($status === 'open')>Abierto</option>
                            <option value="in_progress" @selected($status === 'in_progress')>En curso</option>
                            <option value="completed" @selected($status === 'completed')>Finalizado</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-gray-900 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-800 transition">
                            Filtrar
                        </button>
                        @if ($search || $format || $status)
                            <a href="{{ route('tournaments.index') }}" class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Listado de torneos -->
            @if ($tournaments->isEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-12 text-center">
                    <h3 class="text-lg font-semibold text-gray-900">No se encontraron torneos</h3>
                    <p class="mt-2 text-sm text-gray-500">
                        @if ($search || $format || $status)
                            Prueba a modificar los filtros de búsqueda o limpia la selección actual.
                        @else
                            Todavía no hay torneos registrados en la plataforma.
                        @endif
                    </p>
                    @auth
                        <div class="mt-5">
                            <a href="{{ route('tournaments.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                                + Crear Torneo
                            </a>
                        </div>
                    @endauth
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($tournaments as $tournament)
                        @php
                            $statusMap = [
                                'open' => ['Abierto', 'bg-emerald-100 text-emerald-800'],
                                'in_progress' => ['En curso', 'bg-amber-100 text-amber-800'],
                                'completed' => ['Finalizado', 'bg-gray-100 text-gray-700'],
                            ];
                            [$statusLabel, $statusClass] = $statusMap[$tournament->status] ?? [$tournament->status, 'bg-gray-100 text-gray-700'];
                            $formatLabel = $tournament->format === 'league' ? 'Liguilla' : 'Eliminatoria';
                        @endphp

                        <div class="bg-white shadow-sm sm:rounded-lg border border-gray-200 p-6 flex flex-col justify-between hover:border-indigo-300 transition">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                                        {{ $formatLabel }}
                                    </span>
                                </div>

                                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">
                                    {{ $tournament->game }}
                                </p>
                                <h3 class="mt-1 text-lg font-bold text-gray-900 line-clamp-2">
                                    {{ $tournament->name }}
                                </h3>

                                <div class="mt-4 space-y-1.5 text-sm text-gray-600">
                                    <p>
                                        <span class="text-gray-400">Organizador:</span>
                                        <span class="font-medium text-gray-800">{{ $tournament->organizer->name }}</span>
                                    </p>
                                    <p>
                                        <span class="text-gray-400">Inicio:</span>
                                        <span class="font-medium text-gray-800">
                                            {{ $tournament->start_date ? $tournament->start_date->format('d/m/Y') : 'Por definir' }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-100 flex items-center justify-between">
                                <span class="text-xs font-medium text-gray-500">
                                    Equipos: <strong class="text-gray-900">{{ $tournament->teams_count }} / {{ $tournament->max_teams }}</strong>
                                </span>
                                <a href="{{ route('tournaments.show', $tournament) }}" class="inline-flex items-center px-3 py-1.5 bg-indigo-50 text-indigo-700 rounded-md text-xs font-semibold hover:bg-indigo-100 transition">
                                    Ver torneo &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $tournaments->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
