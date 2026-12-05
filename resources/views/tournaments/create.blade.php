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

                    @php
                        $seriesOptions = [
                            'bo1' => 'BO1 - Mejor de 1',
                            'bo2' => 'BO2 - Mejor de 2',
                            'bo3' => 'BO3 - Mejor de 3',
                            'bo5' => 'BO5 - Mejor de 5',
                            'bo7' => 'BO7 - Mejor de 7',
                        ];
                        $tiebreakerOptions = [
                            'head_to_head' => 'Enfrentamiento directo',
                            'goal_difference' => 'Diferencia de goles/sets',
                            'goals_for' => 'Goles/sets a favor',
                            'fewest_losses' => 'Menor número de derrotas',
                        ];
                    @endphp

                    <!-- Opciones Avanzadas de Personalización -->
                    <div class="pt-6 border-t border-gray-200 space-y-6" x-data="{ seriesScoring: {{ old('settings.scoring.series_scoring') ? 'true' : 'false' }} }">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Opciones Avanzadas de Personalización</h3>
                            <p class="text-xs text-gray-500 mt-0.5">Configura series por fase, sistema de puntuación, restricciones de plantilla y validación de resultados.</p>
                        </div>

                        <!-- 1. Formato de Series por Fase -->
                        <div class="bg-gray-50 rounded-lg p-4 space-y-4 border border-gray-200">
                            <h4 class="text-sm font-semibold text-gray-800">Formato de Series por Fase</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="series_group_stage" value="Fase de grupos / Liguilla" />
                                    <select id="series_group_stage" name="settings[series][group_stage]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        @foreach ($seriesOptions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('settings.series.group_stage', 'bo1') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.series.group_stage')" />
                                </div>

                                <div>
                                    <x-input-label for="series_knockout" value="Rondas eliminatorias" />
                                    <select id="series_knockout" name="settings[series][knockout]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        @foreach ($seriesOptions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('settings.series.knockout', 'bo3') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.series.knockout')" />
                                </div>

                                <div>
                                    <x-input-label for="series_final" value="Gran Final" />
                                    <select id="series_final" name="settings[series][final]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        @foreach ($seriesOptions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('settings.series.final', 'bo5') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.series.final')" />
                                </div>
                            </div>
                        </div>

                        <!-- 2. Puntuación y Desempates -->
                        <div class="bg-gray-50 rounded-lg p-4 space-y-4 border border-gray-200">
                            <h4 class="text-sm font-semibold text-gray-800">Puntuación y Desempates</h4>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="scoring_win" value="Puntos por victoria" />
                                    <x-text-input id="scoring_win" name="settings[scoring][win]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.win', 3)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.win')" />
                                </div>
                                <div>
                                    <x-input-label for="scoring_draw" value="Puntos por empate" />
                                    <x-text-input id="scoring_draw" name="settings[scoring][draw]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.draw', 1)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.draw')" />
                                </div>
                                <div>
                                    <x-input-label for="scoring_loss" value="Puntos por derrota" />
                                    <x-text-input id="scoring_loss" name="settings[scoring][loss]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.loss', 0)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.loss')" />
                                </div>
                            </div>

                            <div class="pt-2">
                                <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="settings[scoring][series_scoring]" value="1" x-model="seriesScoring" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    <span>Puntuación diferenciada por resultado de serie (ej. 2-0 vs 2-1)</span>
                                </label>
                                <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.series_scoring')" />
                            </div>

                            <div x-show="seriesScoring" x-cloak class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2">
                                <div>
                                    <x-input-label for="series_clean_win" value="Victoria limpia" />
                                    <x-text-input id="series_clean_win" name="settings[scoring][series_clean_win]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.series_clean_win', 3)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.series_clean_win')" />
                                </div>
                                <div>
                                    <x-input-label for="series_close_win" value="Victoria ajustada" />
                                    <x-text-input id="series_close_win" name="settings[scoring][series_close_win]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.series_close_win', 2)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.series_close_win')" />
                                </div>
                                <div>
                                    <x-input-label for="series_close_loss" value="Derrota ajustada" />
                                    <x-text-input id="series_close_loss" name="settings[scoring][series_close_loss]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.series_close_loss', 1)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.series_close_loss')" />
                                </div>
                                <div>
                                    <x-input-label for="series_clean_loss" value="Derrota limpia" />
                                    <x-text-input id="series_clean_loss" name="settings[scoring][series_clean_loss]" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('settings.scoring.series_clean_loss', 0)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.series_clean_loss')" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                                @foreach ([0 => 'head_to_head', 1 => 'goal_difference', 2 => 'goals_for'] as $idx => $defaultTb)
                                    <div>
                                        <x-input-label for="tiebreaker_{{ $idx }}" value="Desempate {{ $idx + 1 }}º" />
                                        <select id="tiebreaker_{{ $idx }}" name="settings[scoring][tiebreakers][{{ $idx }}]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                            @foreach ($tiebreakerOptions as $value => $label)
                                                <option value="{{ $value }}" @selected(old("settings.scoring.tiebreakers.{$idx}", $defaultTb) === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <x-input-error class="mt-1" :messages="$errors->get('settings.scoring.tiebreakers.' . $idx)" />
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 3. Participación y Visibilidad -->
                        <div class="bg-gray-50 rounded-lg p-4 space-y-4 border border-gray-200">
                            <h4 class="text-sm font-semibold text-gray-800">Participación y Visibilidad</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="min_roster" value="Mínimo de jugadores (roster)" />
                                    <x-text-input id="min_roster" name="settings[participation][min_roster]" type="number" min="1" max="50" class="mt-1 block w-full" :value="old('settings.participation.min_roster', 1)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.participation.min_roster')" />
                                </div>
                                <div>
                                    <x-input-label for="max_roster" value="Máximo de jugadores (roster)" />
                                    <x-text-input id="max_roster" name="settings[participation][max_roster]" type="number" min="1" max="50" class="mt-1 block w-full" :value="old('settings.participation.max_roster', 20)" />
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.participation.max_roster')" />
                                </div>
                                <div>
                                    <x-input-label for="visibility" value="Visibilidad del torneo" />
                                    <select id="visibility" name="settings[participation][visibility]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        <option value="public" @selected(old('settings.participation.visibility', 'public') === 'public')>Público en el explorador</option>
                                        <option value="private" @selected(old('settings.participation.visibility') === 'private')>Privado mediante enlace de invitación</option>
                                    </select>
                                    <x-input-error class="mt-1" :messages="$errors->get('settings.participation.visibility')" />
                                </div>
                            </div>
                        </div>

                        <!-- 4. Validación de Resultados -->
                        <div class="bg-gray-50 rounded-lg p-4 space-y-4 border border-gray-200">
                            <h4 class="text-sm font-semibold text-gray-800">Validación de Resultados</h4>
                            <div>
                                <x-input-label for="validation_mode" value="Modo de validación de marcadores" />
                                <select id="validation_mode" name="settings[validation][mode]" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                    <option value="direct" @selected(old('settings.validation.mode', 'direct') === 'direct')>Publicación directa</option>
                                    <option value="cross_confirmation" @selected(old('settings.validation.mode') === 'cross_confirmation')>Confirmación cruzada entre capitanes</option>
                                    <option value="screenshot_required" @selected(old('settings.validation.mode') === 'screenshot_required')>Captura de pantalla obligatoria</option>
                                </select>
                                <x-input-error class="mt-1" :messages="$errors->get('settings.validation.mode')" />
                            </div>
                        </div>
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
