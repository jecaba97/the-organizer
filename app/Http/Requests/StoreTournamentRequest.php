<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
        ];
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
