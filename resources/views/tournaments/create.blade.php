<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Crear Nuevo Torneo') }}
            </h2>
            <a href="{{ route('tournaments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                &larr; Volver a Torneos
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6 sm:p-8">
                @include('tournaments.partials.flash-messages')

                <form method="POST" action="{{ route('tournaments.store') }}" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="name" value="Nombre del torneo *" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="Ej: Copa Primavera Valorant" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="game" value="Juego o deporte *" />
                            <x-text-input id="game" name="game" type="text" list="game-suggestions" class="mt-1 block w-full" :value="old('game')" required placeholder="Ej: Valorant, Fútbol 7, Pádel..." />
                            <datalist id="game-suggestions">
                                <option value="Valorant"></option>
                                <option value="League of Legends"></option>
                                <option value="Fútbol 7"></option>
                                <option value="Pádel"></option>
                                <option value="Counter-Strike 2"></option>
                                <option value="Rocket League"></option>
                            </datalist>
                            <x-input-error class="mt-2" :messages="$errors->get('game')" />
                        </div>

                        <div>
                            <x-input-label for="start_date" value="Fecha de inicio (opcional)" />
                            <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date')" />
                            <x-input-error class="mt-2" :messages="$errors->get('start_date')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="format" value="Formato de competición *" />
                            <select id="format" name="format" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                <option value="league" @selected(old('format', 'league') === 'league')>Liguilla - Todos contra todos</option>
                                <option value="knockout" @selected(old('format') === 'knockout')>Eliminatoria directa</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('format')" />
                        </div>

                        <div>
                            <x-input-label for="max_teams" value="Máximo de equipos *" />
                            <select id="max_teams" name="max_teams" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                @foreach ([4, 8, 16, 32] as $size)
                                    <option value="{{ $size }}" @selected((int) old('max_teams', 8) === $size)>{{ $size }} equipos</option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('max_teams')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="description" value="Descripción y reglas (opcional)" />
                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            placeholder="Describe el formato, normas básicas, horarios o premios del torneo..."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        >{{ old('description') }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('description')" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('tournaments.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                            Cancelar
                        </a>
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                            Crear Torneo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
