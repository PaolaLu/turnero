<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Bloqueo;
use App\Models\HorarioAtencion;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Models\Turno;
use App\Models\User;
use App\Services\Disponibilidad;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de ejemplo para probar la reserva en local (Sprint 3). NUNCA en producción.
 *
 *   php artisan db:seed --class=DatosDeEjemploSeeder
 *
 * No borra nada: solo agrega lo que falte.
 * - Horario del negocio (lunes a viernes 9-13 y 16-20, sábado 9-13) solo si no hay ninguno cargado.
 * - Servicios "Corte" y "Color", profesionales Ana y Beto, y clientes de ejemplo.
 * - Feriados y cierres de ejemplo (Navidad, Año Nuevo y una tarde de inventario) y una ausencia de Beto,
 *   solo si no hay ninguno cargado.
 * - Algunos turnos en los próximos días, en horarios libres.
 * Todos los usuarios de ejemplo tienen la contraseña "password".
 */
class DatosDeEjemploSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Los datos de ejemplo no se cargan en producción.');

            return;
        }

        if (HorarioAtencion::count() === 0) {
            foreach (range(1, 5) as $dia) {
                HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '09:00', 'cierre' => '13:00']);
                HorarioAtencion::create(['dia_semana' => $dia, 'apertura' => '16:00', 'cierre' => '20:00']);
            }
            HorarioAtencion::create(['dia_semana' => 6, 'apertura' => '09:00', 'cierre' => '13:00']);
        }

        $corte = Servicio::firstOrCreate(['nombre' => 'Corte'], ['duracion_minutos' => 30, 'precio' => 8000, 'activo' => true]);
        $color = Servicio::firstOrCreate(['nombre' => 'Color'], ['duracion_minutos' => 90, 'precio' => 20000, 'activo' => true]);

        $ana = $this->profesional('Ana Ejemplo', 'ana@turnero.test', [$corte, $color]);
        $beto = $this->profesional('Beto Ejemplo', 'beto@turnero.test', [$corte]);

        $clientes = collect([
            ['Carla Cliente', 'cliente@turnero.test'],
            ['Diego Cliente', 'diego@turnero.test'],
        ])->map(fn ($c) => $this->usuario($c[0], $c[1], Role::Cliente));

        // Sprint 4: Carla tiene teléfono (se ve "Llamar" y "WhatsApp" en la Agenda);
        // Diego no, como un cliente registrado antes de pedir teléfono.
        $carla = $clientes->first();
        if (! $carla->telefono) {
            $carla->update(['telefono' => '11 2345 6789']);
        }

        $this->cierresDeEjemplo($beto);

        // Turnos solo la primera vez (si los clientes de ejemplo todavía no tienen).
        if (Turno::whereIn('cliente_id', $clientes->pluck('id'))->exists()) {
            return;
        }

        $disponibilidad = new Disponibilidad;
        $planes = [[$clientes[0], $corte, $ana], [$clientes[1], $color, $ana], [$clientes[1], $corte, $beto]];

        foreach ($planes as $i => [$cliente, $servicio, $profesional]) {
            // El primer horario libre a partir de mañana (+i días), para que la agenda quede variada.
            $dia = $disponibilidad->diasDisponibles($servicio, $profesional)
                ->first(fn ($d) => $d->gt(today()->addDays($i)));
            $inicio = $dia ? $disponibilidad->horariosLibres($servicio, $profesional, $dia)->first() : null;

            if ($inicio) {
                Turno::create([
                    'cliente_id' => $cliente->id,
                    'profesional_id' => $profesional->id,
                    'servicio_id' => $servicio->id,
                    'inicio' => $inicio,
                    'fin' => $inicio->addMinutes($servicio->duracion_minutos),
                    'duracion_minutos' => $servicio->duracion_minutos,
                    'precio' => $servicio->precio,
                    'estado' => Turno::CONFIRMADO,
                ]);
            }
        }

        $this->command?->info('Datos de ejemplo cargados. Usuarios: cliente@turnero.test, ana@turnero.test (contraseña: password).');
    }

    /**
     * Sprint 5: cierres de ejemplo para ver el aviso del inicio y los días bloqueados al reservar.
     * Solo si el negocio todavía no cargó ninguno. La tarde de inventario cae siempre dentro de los
     * próximos 30 días, así el aviso amarillo del inicio se ve enseguida.
     */
    private function cierresDeEjemplo(Profesional $beto): void
    {
        if (Bloqueo::exists()) {
            return;
        }

        $hoy = today()->toImmutable();
        // El próximo día que todavía no pasó (este año o el que viene).
        $proximo = fn (int $mes, int $dia) => $hoy->setDate($hoy->year, $mes, $dia)->lt($hoy)
            ? $hoy->setDate($hoy->year + 1, $mes, $dia)
            : $hoy->setDate($hoy->year, $mes, $dia);

        // Inventario: el primer día de lunes a viernes a partir de dentro de 3 días, de 16 a 20.
        $inventario = $hoy->addDays(3);
        while ($inventario->isWeekend()) {
            $inventario = $inventario->addDay();
        }

        // Ausencia de Beto (Sprint 5, HU2): el primer día de lunes a viernes a partir de dentro de 5 días.
        $capacitacion = $hoy->addDays(5);
        while ($capacitacion->isWeekend()) {
            $capacitacion = $capacitacion->addDay();
        }

        foreach ([
            ['fecha' => $capacitacion, 'motivo' => 'Capacitación', 'profesional' => $beto->id],
            ['fecha' => $proximo(12, 25), 'motivo' => 'Navidad'],
            ['fecha' => $proximo(1, 1), 'motivo' => 'Año Nuevo'],
            ['fecha' => $inventario, 'motivo' => 'Inventario', 'horas' => ['16:00', '20:00']],
        ] as $cierre) {
            Bloqueo::create([
                'profesional_id' => $cierre['profesional'] ?? null,
                'fecha_desde' => $cierre['fecha']->toDateString(),
                'fecha_hasta' => $cierre['fecha']->toDateString(),
                'hora_desde' => $cierre['horas'][0] ?? null,
                'hora_hasta' => $cierre['horas'][1] ?? null,
                'motivo' => $cierre['motivo'],
            ]);
        }
    }

    private function usuario(string $nombre, string $email, Role $rol): User
    {
        $usuario = User::firstOrNew(['email' => $email]);
        if (! $usuario->exists) {
            $usuario->forceFill([
                'name' => $nombre,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role' => $rol,
            ])->save();
        }

        return $usuario;
    }

    private function profesional(string $nombre, string $email, array $servicios): Profesional
    {
        $usuario = $this->usuario($nombre, $email, Role::Profesional);
        $profesional = Profesional::firstOrNew(['user_id' => $usuario->id]);
        $profesional->user_id = $usuario->id;
        $profesional->save();
        $profesional->servicios()->syncWithoutDetaching(collect($servicios)->pluck('id'));

        return $profesional;
    }
}
