<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Una franja de atención de un día de la semana (1 = lunes ... 7 = domingo).
 *
 * Un día puede tener varias franjas (horario cortado). Un día sin franjas está cerrado.
 */
class HorarioAtencion extends Model
{
    protected $table = 'horarios_atencion';

    protected $fillable = ['dia_semana', 'apertura', 'cierre'];

    public const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    protected function casts(): array
    {
        return ['dia_semana' => 'integer'];
    }

    /**
     * Texto de la franja, ej: "09:00 a 13:00".
     */
    public function resumen(): string
    {
        return substr($this->apertura, 0, 5).' a '.substr($this->cierre, 0, 5);
    }

    /**
     * Semana completa para mostrar: [1 => ['dia' => 'Lunes', 'texto' => '09:00 a 13:00 y 16:00 a 20:00'], ...]
     *
     * @return Collection<int, array{dia: string, abierto: bool, texto: string}>
     */
    public static function semana(): Collection
    {
        $porDia = static::orderBy('dia_semana')->orderBy('apertura')->get()->groupBy('dia_semana');

        return collect(self::DIAS)->map(function (string $nombre, int $dia) use ($porDia) {
            $franjas = $porDia->get($dia, collect());

            return [
                'dia' => $nombre,
                'abierto' => $franjas->isNotEmpty(),
                'texto' => $franjas->isEmpty()
                    ? 'Cerrado'
                    : $franjas->map->resumen()->join(', ', ' y '),
            ];
        });
    }
}
