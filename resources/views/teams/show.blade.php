<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                [{{ $team->tag }}] {{ $team->name }}
            </h2>
            <a href="{{ route('teams.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                &larr; Volver a Equipos
            </a>
        </div>
    </x-slot>

    @php
        $isMember = $team->members->contains(auth()->id());
        $isCaptain = auth()->id() === $team->captain_id;
    @endphp

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('teams.partials.flash-messages')

            <!-- Ficha principal del equipo -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-6">
                    <div class="flex items-start gap-5">
                        @if ($team->logo)
                            <img src="{{ Storage::url($team->logo) }}" alt="{{ $team->name }}" class="h-20 w-20 rounded-xl object-cover border border-gray-200 shrink-0">
                        @else
                            <div class="h-20 w-20 rounded-xl bg-gray-900 text-white font-bold text-lg flex items-center justify-center shrink-0">
                                [{{ $team->tag }}]
                            </div>
                        @endif

                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                                [{{ $team->tag }}]
                            </span>
                            <h3 class="mt-1 text-2xl font-bold text-gray-900">{{ $team->name }}</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                Capitán: <span class="font-medium text-gray-800">{{ $team->captain->name }}</span>
                                ({{ $team->captain->email }})
                            </p>
                            @if ($team->description)
                                <p class="mt-3 text-sm text-gray-700 leading-relaxed max-w-2xl">
                                    {{ $team->description }}
                                </p>
                            @else
                                <p class="mt-3 text-sm text-gray-400 italic">Sin descripción.</p>
                            @endif
                        </div>
                    </div>

                    <!-- Acciones del equipo -->
                    <div class="flex flex-wrap gap-3 shrink-0">
                        @can('update', $team)
                            <a href="{{ route('teams.edit', $team) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                                Editar
                            </a>
                            <form method="POST" action="{{ route('teams.destroy', $team) }}" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este equipo? Esta acción no se puede deshacer.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                    Eliminar equipo
                                </button>
                            </form>
                        @endcan

                        @if ($isMember && ! $isCaptain)
                            <form method="POST" action="{{ route('teams.leave', $team) }}" onsubmit="return confirm('¿Seguro que deseas abandonar este equipo?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700 transition">
                                    Abandonar equipo
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Añadir miembro (solo capitán) -->
            @can('addMember', $team)
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900">Añadir miembro al roster</h4>
                    <p class="mt-1 text-sm text-gray-600">Introduce el correo electrónico de un usuario registrado en TheOrganizer.</p>

                    <form method="POST" action="{{ route('teams.members.add', $team) }}" class="mt-4 flex flex-col sm:flex-row gap-3">
                        @csrf
                        <div class="flex-1">
                            <label for="email" class="sr-only">Correo electrónico del jugador</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                placeholder="jugador@ejemplo.com"
                                class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            >
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                            + Añadir miembro
                        </button>
                    </form>
                </div>
            @endcan

            <!-- Roster / Lista de miembros -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h4 class="text-lg font-semibold text-gray-900">
                        Roster ({{ $team->members->count() }})
                    </h4>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-600 uppercase text-xs">Jugador</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-600 uppercase text-xs">Correo</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-600 uppercase text-xs">Rol</th>
                                <th scope="col" class="px-4 py-3 text-left font-semibold text-gray-600 uppercase text-xs">Fecha de unión</th>
                                @can('removeMember', $team)
                                    <th scope="col" class="px-4 py-3 text-right font-semibold text-gray-600 uppercase text-xs">Acciones</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach ($team->members as $member)
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            @if ($member->avatar)
                                                <img src="{{ Storage::url($member->avatar) }}" alt="{{ $member->name }}" class="h-8 w-8 rounded-full object-cover border border-gray-200">
                                            @else
                                                <span class="h-8 w-8 rounded-full bg-indigo-600 text-white text-xs font-semibold flex items-center justify-center uppercase">
                                                    {{ mb_substr($member->name, 0, 2) }}
                                                </span>
                                            @endif
                                            <span class="font-medium text-gray-900">{{ $member->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-gray-600">
                                        {{ $member->email }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($member->pivot->role === 'captain')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                                Capitán
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                                Miembro
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-gray-500">
                                        {{ \Carbon\Carbon::parse($member->pivot->joined_at)->format('d/m/Y') }}
                                    </td>
                                    @can('removeMember', $team)
                                        <td class="px-4 py-3 whitespace-nowrap text-right">
                                            @if ($member->id !== $team->captain_id)
                                                <form method="POST" action="{{ route('teams.members.remove', [$team, $member]) }}" onsubmit="return confirm('¿Expulsar a {{ $member->name }} del equipo?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-800">
                                                        Expulsar
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
