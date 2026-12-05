<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Equipos') }}
            </h2>
            <a href="{{ route('teams.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                + Crear Equipo
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('teams.partials.flash-messages')

            <!-- Buscador -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('teams.index') }}" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <label for="search" class="sr-only">Buscar equipo por nombre o tag</label>
                        <input
                            id="search"
                            name="search"
                            type="text"
                            value="{{ $search ?? '' }}"
                            placeholder="Buscar por nombre o tag (ej. MAD, VLC)..."
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        >
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                            Buscar
                        </button>
                        @if (!empty($search))
                            <a href="{{ route('teams.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Grid de equipos -->
            @if ($teams->isEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-12 text-center">
                    <p class="text-gray-600 text-sm">
                        @if (!empty($search))
                            No se encontraron equipos que coincidan con "{{ $search }}".
                        @else
                            Todavía no hay equipos registrados. ¡Sé el primero en crear uno!
                        @endif
                    </p>
                    <a href="{{ route('teams.create') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                        + Crear Equipo
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($teams as $team)
                        <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-col justify-between border border-gray-100 hover:border-indigo-200 transition">
                            <div>
                                <div class="flex items-center gap-4">
                                    @if ($team->logo)
                                        <img src="{{ Storage::url($team->logo) }}" alt="{{ $team->name }}" class="h-14 w-14 rounded-lg object-cover border border-gray-200 shrink-0">
                                    @else
                                        <div class="h-14 w-14 rounded-lg bg-gray-900 text-white font-bold text-sm flex items-center justify-center shrink-0">
                                            [{{ $team->tag }}]
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <span class="inline-block text-xs font-semibold text-indigo-600 uppercase tracking-wider">
                                            [{{ $team->tag }}]
                                        </span>
                                        <h3 class="text-lg font-bold text-gray-900 truncate">
                                            {{ $team->name }}
                                        </h3>
                                    </div>
                                </div>

                                @if ($team->description)
                                    <p class="mt-4 text-sm text-gray-600 line-clamp-2">
                                        {{ $team->description }}
                                    </p>
                                @endif
                            </div>

                            <div class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
                                <div class="space-y-1">
                                    <p>Capitán: <span class="font-medium text-gray-800">{{ $team->captain->name }}</span></p>
                                    <p>Miembros: <span class="font-medium text-gray-800">{{ $team->members_count }}</span></p>
                                </div>
                                <a href="{{ route('teams.show', $team) }}" class="inline-flex items-center px-3 py-2 bg-indigo-50 text-indigo-700 rounded-md font-semibold text-xs hover:bg-indigo-100 transition">
                                    Ver equipo
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $teams->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
