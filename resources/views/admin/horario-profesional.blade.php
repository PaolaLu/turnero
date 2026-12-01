<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Horario de {{ $profesional->user->name }}</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <livewire:admin.horario-profesional :profesional="$profesional" />
        </div>
    </div>
</x-app-layout>
