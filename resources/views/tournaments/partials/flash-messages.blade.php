@php
    $statusMessages = [
        'tournament-created' => 'Torneo creado correctamente.',
        'tournament-deleted' => 'Torneo eliminado correctamente.',
        'team-enrolled' => 'Equipo inscrito en el torneo correctamente.',
        'team-withdrawn' => 'Equipo retirado del torneo correctamente.',
        'fixtures-generated' => 'Cuadro y calendario generados correctamente.',
        'match-created' => 'Partido añadido manualmente correctamente.',
        'score-reported' => 'Marcador registrado y clasificación actualizada.',
        'score-pending-confirmation' => 'Marcador registrado. Pendiente de confirmación por el equipo rival o el organizador.',
        'score-confirmed' => 'Resultado confirmado y clasificación actualizada.',
        'score-already-confirmed' => 'Este marcador ya había sido confirmado anteriormente.',
    ];
    $status = session('status');
    $statusText = $status ? ($statusMessages[$status] ?? $status) : null;
@endphp

@if ($statusText || session('success'))
    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
        {{ session('success') ?? $statusText }}
    </div>
@endif

@if (session('error'))
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 p-4 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
