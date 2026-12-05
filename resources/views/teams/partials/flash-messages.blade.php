@php
    $statusMessages = [
        'team-created' => 'Equipo creado correctamente.',
        'team-updated' => 'Equipo actualizado correctamente.',
        'team-deleted' => 'Equipo eliminado correctamente.',
        'member-added' => 'Miembro añadido al equipo correctamente.',
        'member-removed' => 'Miembro expulsado del equipo.',
        'team-left' => 'Has abandonado el equipo.',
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
