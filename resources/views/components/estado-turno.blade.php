{{--
    Etiqueta con el estado de un turno (Sprint 7, HU1). El mismo color e ícono en todo el sistema:
    Confirmado = verde, Falta aprobar/confirmar = ámbar, Cancelado y Pasado = gris.
    Sprint 8, HU1: Atendido = color del negocio, No vino = rojo.

    Uso: <x-estado-turno :turno="$turno" />                  (Agenda: lo que ve el negocio)
         <x-estado-turno :turno="$turno" para="cliente" />   (Mis turnos: lo que ve el cliente)
--}}
@props(['turno', 'para' => 'negocio'])

@php
    use App\Models\Turno;

    $esCliente = $para === 'cliente';

    [$texto, $clases, $icono] = match (true) {
        $turno->estado === Turno::CANCELADO => [
            $esCliente && $turno->cancelado_por === Turno::CANCELADO_POR_NEGOCIO ? 'Cancelado por el negocio' : 'Cancelado',
            'bg-gray-100 text-gray-700', 'x-circle',
        ],
        $turno->estado === Turno::COMPLETADO => ['Atendido', 'bg-marca-100 text-marca-800', 'check-circle'],
        $turno->estado === Turno::AUSENTE => [
            $esCliente ? 'No asististe' : 'No vino',
            'bg-red-100 text-red-800', 'user-minus',
        ],
        $esCliente && $turno->inicio->isPast() => ['Pasado', 'bg-gray-100 text-gray-700', 'clock'],
        $turno->estado === Turno::PENDIENTE => [
            $esCliente ? 'Falta confirmar' : 'Falta aprobar',
            'bg-amber-100 text-amber-900', 'clock',
        ],
        default => ['Confirmado', 'bg-green-100 text-green-800', 'check-circle'],
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-1 text-xs font-medium {$clases}"]) }}>
    <x-icono :nombre="$icono" class="h-4 w-4" />
    {{ $texto }}
</span>
