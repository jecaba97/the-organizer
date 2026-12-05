<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Crear Equipo') }}
            </h2>
            <a href="{{ route('teams.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                &larr; Volver a Equipos
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('teams.store') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="name" :value="__('Nombre del equipo')" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus maxlength="100" placeholder="Ej. Madrid Titans" />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="tag" :value="__('Tag (máx. 5 caracteres alfanuméricos)')" />
                        <x-text-input id="tag" name="tag" type="text" class="mt-1 block w-full uppercase" :value="old('tag')" required maxlength="5" placeholder="Ej. MAD" />
                        <x-input-error class="mt-2" :messages="$errors->get('tag')" />
                    </div>

                    <div>
                        <x-input-label for="description" :value="__('Descripción (opcional)')" />
                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="1000"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            placeholder="Describe el estilo de juego, objetivos o requisitos de tu equipo..."
                        >{{ old('description') }}</textarea>
                        <x-input-error class="mt-2" :messages="$errors->get('description')" />
                    </div>

                    <div>
                        <x-input-label for="logo" :value="__('Escudo / Logo (opcional)')" />
                        <input
                            id="logo"
                            name="logo"
                            type="file"
                            accept="image/*"
                            class="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                        />
                        <p class="mt-1 text-xs text-gray-500">JPG, PNG o WEBP. Máximo 2 MB.</p>
                        <x-input-error class="mt-2" :messages="$errors->get('logo')" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('teams.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                            Cancelar
                        </a>
                        <x-primary-button>
                            Crear Equipo
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
