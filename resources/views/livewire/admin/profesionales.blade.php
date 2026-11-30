{{-- Pantalla "Profesionales". Mobile-first: formulario arriba y lista en tarjetas. --}}
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
        <p class="text-sm text-gray-600">Las personas que atienden turnos. Cada una recibe un email para crear su contraseña.</p>
        @unless ($mostrarFormulario)
            <x-primary-button type="button" wire:click="nuevo" class="shrink-0 self-start sm:self-auto">+ Nuevo profesional</x-primary-button>
        @endunless
    </div>

    @unless ($adminAtiende)
        <div class="bg-indigo-50 border border-indigo-100 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center gap-3">
            <p class="flex-1 text-sm text-indigo-900">¿Vos también atendés turnos? Sumate como profesional sin crear otra cuenta.</p>
            <x-secondary-button type="button" wire:click="yoTambienAtiendo" class="self-start sm:self-auto">Yo también atiendo</x-secondary-button>
        </div>
    @endunless

    @if ($aviso)
        <p class="text-sm text-green-700" wire:key="aviso-{{ md5($aviso) }}">{{ $aviso }}</p>
    @endif

    @if ($mostrarFormulario)
        <form wire:submit="guardar" class="bg-white shadow sm:rounded-lg p-4 sm:p-6 space-y-4">
            <h3 class="text-lg font-medium text-gray-900">{{ $editandoId ? 'Editar profesional' : 'Nuevo profesional' }}</h3>

            <div>
                <x-input-label for="nombre" value="Nombre *" />
                <x-text-input id="nombre" wire:model="nombre" class="mt-1 block w-full" required maxlength="255"
                              placeholder="Ej: Lola García" />
                <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" value="Email *" />
                @if ($editandoId)
                    <p class="mt-1 text-gray-700">{{ $email }}</p>
                    <p class="text-xs text-gray-500">El email es su usuario para ingresar y no se puede cambiar desde acá.</p>
                @else
                    <x-text-input id="email" type="email" wire:model="email" class="mt-1 block w-full" required maxlength="255" />
                    <p class="mt-1 text-xs text-gray-500">Le llega un email para crear su contraseña.</p>
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                @endif
            </div>

            <div>
                <x-input-label for="descripcion" value="Descripción corta" />
                <x-text-input id="descripcion" wire:model="descripcion" class="mt-1 block w-full" maxlength="100"
                              placeholder="Ej: Colorista" />
                <p class="mt-1 text-xs text-gray-500">Se muestra a los clientes.</p>
                <x-input-error :messages="$errors->get('descripcion')" class="mt-2" />
            </div>

            <div class="flex items-center gap-4">
                <x-primary-button wire:loading.attr="disabled">{{ __('Save') }}</x-primary-button>
                <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
            </div>
        </form>
    @endif

    {{-- Lista de profesionales --}}
    @if ($profesionales->isEmpty())
        <div class="bg-white shadow sm:rounded-lg p-6 text-center text-gray-500">
            Todavía no cargaste profesionales.
        </div>
    @else
        <ul class="bg-white shadow sm:rounded-lg divide-y divide-gray-100">
            @foreach ($profesionales as $profesional)
                <li wire:key="profesional-{{ $profesional->id }}" class="p-4 flex items-start gap-3 {{ $profesional->activo ? '' : 'bg-gray-50' }}">
                    <div class="flex-1 min-w-0">
                        <p class="font-medium {{ $profesional->activo ? 'text-gray-900' : 'text-gray-400' }}">
                            {{ $profesional->user->name }}
                            @if ($profesional->esDelAdmin())
                                <span class="ms-1 rounded bg-indigo-100 px-1.5 py-0.5 text-xs font-normal text-indigo-700">Admin</span>
                            @endif
                            @unless ($profesional->activo)
                                <span class="ms-1 rounded bg-gray-200 px-1.5 py-0.5 text-xs font-normal text-gray-600">Inactivo</span>
                            @endunless
                        </p>
                        @if ($profesional->descripcion)
                            <p class="text-sm {{ $profesional->activo ? 'text-gray-600' : 'text-gray-400' }}">{{ $profesional->descripcion }}</p>
                        @endif
                        <p class="text-sm text-gray-500 truncate">{{ $profesional->user->email }}</p>
                    </div>

                    <div class="flex flex-col items-end gap-2 text-sm">
                        <button type="button" wire:click="editar({{ $profesional->id }})"
                                class="font-medium text-indigo-600 hover:text-indigo-800">Editar</button>
                        <button type="button" wire:click="alternarActivo({{ $profesional->id }})"
                                class="font-medium {{ $profesional->activo ? 'text-gray-500 hover:text-red-600' : 'text-green-700 hover:text-green-900' }}">
                            {{ $profesional->activo ? 'Desactivar' : 'Activar' }}
                        </button>
                        @if (! $profesional->esDelAdmin() && $profesional->activo)
                            <button type="button" wire:click="reenviarInvitacion({{ $profesional->id }})"
                                    class="text-gray-500 hover:text-indigo-700">Reenviar invitación</button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
