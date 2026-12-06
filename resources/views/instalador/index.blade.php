{{-- Instalador web (Sprint 6, HU2). Página única: requisitos, base de datos, negocio y administrador. --}}
<x-guest-layout>
    <h1 class="text-xl font-semibold text-gray-900">Instalar el sistema de turnos</h1>
    <p class="mt-1 text-sm text-gray-600">Completá los datos una sola vez. Al terminar, esta página deja de existir.</p>

    {{-- 1. Requisitos del servidor --}}
    <section class="mt-6">
        <h2 class="font-medium text-gray-900">1. Revisión del servidor</h2>
        <ul class="mt-2 space-y-2">
            @foreach ($requisitos as $requisito)
                <li class="flex gap-2 text-sm" data-requisito="{{ $requisito['estado'] }}">
                    <span @class([
                        'shrink-0 inline-flex items-center rounded-full text-xs font-semibold px-2 h-5',
                        'bg-green-100 text-green-800' => $requisito['estado'] === 'ok',
                        'bg-yellow-100 text-yellow-800' => $requisito['estado'] === 'aviso',
                        'bg-red-100 text-red-800' => $requisito['estado'] === 'error',
                    ])>{{ ['ok' => 'Bien', 'aviso' => 'Revisar', 'error' => 'Error'][$requisito['estado']] }}</span>
                    <span>
                        <span class="text-gray-900">{{ $requisito['nombre'] }}:</span>
                        <span class="text-gray-600">{{ $requisito['detalle'] }}</span>
                        @if ($requisito['ayuda'])
                            <span class="block text-gray-800">{{ $requisito['ayuda'] }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    @if (! $requisitosOk)
        <div class="mt-6 p-3 rounded-md bg-red-50 border border-red-200 text-sm text-red-800">
            Corregí los puntos en rojo y recargá la página para seguir.
        </div>
    @else
        @error('instalacion')
            <div class="mt-6 p-3 rounded-md bg-red-50 border border-red-200 text-sm text-red-800" role="alert">
                <p class="font-medium">No se pudo instalar.</p>
                <p>{{ $message }}</p>
            </div>
        @enderror

        <form method="POST" action="{{ route('instalar.guardar') }}" class="mt-6 space-y-8"
              x-data="{ enviando: false }" @submit="enviando = true">
            @csrf

            {{-- 2. Base de datos --}}
            <section class="space-y-4">
                <div>
                    <h2 class="font-medium text-gray-900">2. Base de datos</h2>
                    <p class="text-sm text-gray-600">Creala antes en hPanel &gt; Bases de datos &gt; Administración y copiá los datos de ahí.</p>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <x-input-label for="host" value="Servidor" />
                        <x-text-input id="host" name="host" class="block mt-1 w-full" :value="old('host', 'localhost')" required />
                        <x-input-error :messages="$errors->get('host')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="puerto" value="Puerto" />
                        <x-text-input id="puerto" name="puerto" type="number" class="block mt-1 w-full" :value="old('puerto', 3306)" required />
                        <x-input-error :messages="$errors->get('puerto')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="base" value="Nombre de la base" />
                    <x-text-input id="base" name="base" class="block mt-1 w-full" :value="old('base')" placeholder="u123456789_turnos" required autocomplete="off" />
                    <x-input-error :messages="$errors->get('base')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="usuario" value="Usuario de la base" />
                    <x-text-input id="usuario" name="usuario" class="block mt-1 w-full" :value="old('usuario')" placeholder="u123456789_turnos" required autocomplete="off" />
                    <x-input-error :messages="$errors->get('usuario')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="clave" value="Contraseña de la base" />
                    <x-text-input id="clave" name="clave" type="password" class="block mt-1 w-full" autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('clave')" class="mt-2" />
                </div>
            </section>

            {{-- 3. Negocio --}}
            <section class="space-y-4">
                <h2 class="font-medium text-gray-900">3. El negocio</h2>

                <div>
                    <x-input-label for="negocio" value="Nombre del negocio" />
                    <x-text-input id="negocio" name="negocio" class="block mt-1 w-full" :value="old('negocio')" placeholder="Peluquería Lola" required />
                    <x-input-error :messages="$errors->get('negocio')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="url" value="Dirección del sitio" />
                    <x-text-input id="url" name="url" type="url" class="block mt-1 w-full" :value="old('url', $urlSugerida)" required />
                    <p class="mt-1 text-xs text-gray-500">La que se ve arriba en el navegador. Tiene que empezar con https:// (SSL activado).</p>
                    <x-input-error :messages="$errors->get('url')" class="mt-2" />
                </div>
            </section>

            {{-- 4. Administrador --}}
            <section class="space-y-4">
                <div>
                    <h2 class="font-medium text-gray-900">4. Tu cuenta de administrador</h2>
                    <p class="text-sm text-gray-600">Con esta cuenta el dueño del negocio entra a configurar todo.</p>
                </div>

                <div>
                    <x-input-label for="admin_nombre" value="Nombre" />
                    <x-text-input id="admin_nombre" name="admin_nombre" class="block mt-1 w-full" :value="old('admin_nombre')" required autocomplete="name" />
                    <x-input-error :messages="$errors->get('admin_nombre')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="admin_email" value="Email" />
                    <x-text-input id="admin_email" name="admin_email" type="email" class="block mt-1 w-full" :value="old('admin_email')" required autocomplete="username" />
                    <x-input-error :messages="$errors->get('admin_email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="admin_clave" value="Contraseña (mínimo 8 caracteres)" />
                    <x-text-input id="admin_clave" name="admin_clave" type="password" class="block mt-1 w-full" required autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('admin_clave')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="admin_clave_confirmation" value="Repetir contraseña" />
                    <x-text-input id="admin_clave_confirmation" name="admin_clave_confirmation" type="password" class="block mt-1 w-full" required autocomplete="new-password" />
                </div>
            </section>

            <div>
                <x-primary-button class="w-full justify-center" x-bind:disabled="enviando">
                    <span x-show="! enviando">Instalar</span>
                    <span x-show="enviando" x-cloak>Instalando… (puede tardar un minuto)</span>
                </x-primary-button>
            </div>
        </form>
    @endif
</x-guest-layout>
