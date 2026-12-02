<?php

namespace App\Services;

use App\Models\Negocio;
use App\Models\Turno;
use App\Notifications\TurnoActualizado;

/**
 * Recordatorios por email antes del turno (Sprint 4, HU4).
 *
 * La tarea programada lo corre cada 15 minutos. Busca los turnos confirmados que empiezan
 * dentro de las próximas N horas (regla "Recordatorio por email") y que todavía no tuvieron
 * recordatorio, y les manda uno solo (se marca recordatorio_enviado_at).
 *
 * No se recuerda:
 * - un turno pendiente o cancelado;
 * - un turno reservado cuando ya faltaba menos que N horas (acaba de recibir la confirmación).
 */
class Recordatorios
{
    /** @return int cuántos recordatorios se pusieron en la cola */
    public function enviarPendientes(): int
    {
        $horas = Negocio::actual()->horas_recordatorio;
        if ($horas <= 0) {
            return 0;
        }

        $turnos = Turno::with('cliente')
            ->where('estado', Turno::CONFIRMADO)
            ->whereNull('recordatorio_enviado_at')
            ->where('inicio', '>', now())
            ->where('inicio', '<=', now()->addHours($horas))
            ->orderBy('inicio')
            ->get();

        $enviados = 0;
        foreach ($turnos as $turno) {
            if ($turno->created_at && $turno->created_at->gt($turno->inicio->subHours($horas))) {
                continue; // se reservó ya dentro de la ventana: el email de confirmación alcanza
            }

            // Primero se marca y después se encola: aunque la tarea se corte, nunca sale dos veces.
            $turno->update(['recordatorio_enviado_at' => now()]);
            $turno->avisarAlCliente(TurnoActualizado::RECORDATORIO);
            $enviados++;
        }

        return $enviados;
    }
}
