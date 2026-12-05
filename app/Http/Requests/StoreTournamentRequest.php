<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTournamentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'game' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
            'format' => ['required', 'string', 'in:league,knockout'],
            'max_teams' => ['required', 'integer', 'min:2', 'max:32'],
            'start_date' => ['nullable', 'date'],
            'settings' => ['nullable', 'array'],
            'settings.series' => ['nullable', 'array'],
            'settings.series.group_stage' => ['nullable', 'string', 'in:bo1,bo2,bo3,bo5,bo7'],
            'settings.series.knockout' => ['nullable', 'string', 'in:bo1,bo2,bo3,bo5,bo7'],
            'settings.series.final' => ['nullable', 'string', 'in:bo1,bo2,bo3,bo5,bo7'],
            'settings.scoring' => ['nullable', 'array'],
            'settings.scoring.win' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.draw' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.loss' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.series_scoring' => ['nullable', 'boolean'],
            'settings.scoring.series_clean_win' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.series_close_win' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.series_close_loss' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.series_clean_loss' => ['nullable', 'integer', 'min:0', 'max:100'],
            'settings.scoring.tiebreakers' => ['nullable', 'array', 'max:4'],
            'settings.scoring.tiebreakers.*' => ['required', 'string', 'distinct', 'in:head_to_head,goal_difference,goals_for,fewest_losses'],
            'settings.participation' => ['nullable', 'array'],
            'settings.participation.min_roster' => ['nullable', 'integer', 'min:1', 'max:50'],
            'settings.participation.max_roster' => ['nullable', 'integer', 'min:1', 'max:50'],
            'settings.participation.visibility' => ['nullable', 'string', 'in:public,private'],
            'settings.validation' => ['nullable', 'array'],
            'settings.validation.mode' => ['nullable', 'string', 'in:direct,cross_confirmation,screenshot_required'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $minRoster = $this->input('settings.participation.min_roster');
            $maxRoster = $this->input('settings.participation.max_roster');

            if ($minRoster !== null && $maxRoster !== null && (int) $minRoster > (int) $maxRoster) {
                $validator->errors()->add(
                    'settings.participation.max_roster',
                    'El máximo de jugadores del roster debe ser mayor o igual al mínimo.'
                );
            }
        });
    }

    /**
     * Get custom validation messages in Spanish.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del torneo es obligatorio.',
            'name.max' => 'El nombre del torneo no puede superar los 120 caracteres.',
            'game.required' => 'El juego o deporte es obligatorio.',
            'game.max' => 'El juego o deporte no puede superar los 80 caracteres.',
            'format.required' => 'El formato del torneo es obligatorio.',
            'format.in' => 'El formato seleccionado debe ser liga o eliminatoria.',
            'max_teams.required' => 'El número máximo de equipos es obligatorio.',
            'max_teams.integer' => 'El número máximo de equipos debe ser un número entero.',
            'max_teams.min' => 'El torneo debe admitir al menos 2 equipos.',
            'max_teams.max' => 'El torneo no puede superar los 32 equipos.',
            'start_date.date' => 'La fecha de inicio no es válida.',
            'settings.series.*.in' => 'El formato de serie debe ser bo1, bo2, bo3, bo5 o bo7.',
            'settings.scoring.*.integer' => 'Los valores de puntuación deben ser números enteros.',
            'settings.scoring.tiebreakers.*.distinct' => 'Los criterios de desempate no pueden repetirse.',
            'settings.scoring.tiebreakers.*.in' => 'Uno de los criterios de desempate seleccionados no es válido.',
            'settings.participation.min_roster.integer' => 'El mínimo de roster debe ser un número entero.',
            'settings.participation.max_roster.integer' => 'El máximo de roster debe ser un número entero.',
            'settings.participation.visibility.in' => 'La visibilidad debe ser pública o privada.',
            'settings.validation.mode.in' => 'El modo de validación seleccionado no es válido.',
        ];
    }

    /**
     * Get custom attribute names in Spanish.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'game' => 'juego',
            'description' => 'descripción',
            'format' => 'formato',
            'max_teams' => 'máximo de equipos',
            'start_date' => 'fecha de inicio',
        ];
    }
}
