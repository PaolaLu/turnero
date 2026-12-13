<?php

use App\Notifications\EmailDePrueba;
use App\Services\EstadoDelSistema;
use App\Services\ListaDeEspera;
use App\Services\PagoDeSena;
use App\Services\Recordatorios;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

/*
|--------------------------------------------------------------------------
| Tareas programadas (Sprint 4, HU2)
|--------------------------------------------------------------------------
| En Hostinger no hay procesos permanentes (ni Supervisor ni Redis): un único cron de hPanel
| corre "php artisan schedule:run" cada minuto y Laravel decide qué tarea toca.
| En Laragon (Windows no tiene cron) se usa "php artisan schedule:work" en una terminal,
| o "php artisan schedule:run" a mano. Ver docs/instalacion.md.
*/

// Procesa la cola de emails y termina cuando queda vacía (nunca queda corriendo).
// --max-time=50: corta antes del minuto siguiente; withoutOverlapping evita dos a la vez.
Schedule::command('queue:work', ['--stop-when-empty', '--tries=3', '--max-time=50'])
    ->everyMinute()
    ->withoutOverlapping(5)
    ->name('procesar-cola-de-emails');

// Recordatorios antes del turno (Sprint 4, HU4): cada 15 minutos busca los que tocan
// y los pone en la cola; salen en la próxima pasada de la tarea de arriba.
Schedule::command('turnero:recordatorios')->everyFifteenMinutes()->withoutOverlapping(10);

// Latido (Sprint 6, HU1): deja la hora de cada pasada del cron, para que la pantalla
// "Estado del sistema" y "php artisan turnero:estado" muestren si el cron está corriendo.
// Es una función (no un comando aparte): anda aunque el servidor no permita lanzar procesos.
Schedule::call(fn () => EstadoDelSistema::registrarLatido())->everyMinute()->name('latido-del-cron');

// Señas (Sprint 8, HU4): confirma los turnos que pagaron y libera los que no pagaron a tiempo.
Schedule::command('turnero:senas')->everyMinute()->withoutOverlapping(5);

// Lista de espera (Sprint 8, HU2): borra las anotaciones de días que ya pasaron.
Schedule::command('turnero:limpiar-esperas')->dailyAt('03:00');

// Borra los envíos fallidos de hace más de 30 días, para que la tabla no crezca sin fin.
Schedule::command('queue:prune-failed', ['--hours=720'])->daily();

/*
|--------------------------------------------------------------------------
| Comandos propios
|--------------------------------------------------------------------------
*/

Artisan::command('turnero:email-prueba {email : A qué dirección mandar el email de prueba}', function (string $email) {
    if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
        $this->error("\"{$email}\" no es un email válido.");

        return 1;
    }

    Notification::route('mail', $email)->notify(new EmailDePrueba);

    $this->info("Email de prueba a {$email} puesto en la cola.");
    $this->line('Sale cuando corre la tarea programada (php artisan schedule:run). En local queda en storage/logs/laravel.log.');

    return 0;
})->purpose('Manda un email de prueba para verificar la cola y el correo');

Artisan::command('turnero:recordatorios', function (Recordatorios $recordatorios) {
    $cantidad = $recordatorios->enviarPendientes();
    $this->info($cantidad === 1 ? '1 recordatorio puesto en la cola.' : "{$cantidad} recordatorios puestos en la cola.");
})->purpose('Pone en la cola los recordatorios de los turnos que se acercan');

Artisan::command('turnero:senas', function (PagoDeSena $pagos) {
    ['pagados' => $pagados, 'vencidos' => $vencidos] = $pagos->revisarPendientes();
    $this->info("Señas: {$pagados} pagadas, {$vencidos} vencidas.");
})->purpose('Revisa las señas pendientes: confirma las pagadas y libera las vencidas (Sprint 8)');

Artisan::command('turnero:limpiar-esperas', function (ListaDeEspera $lista) {
    $cantidad = $lista->limpiarVencidas();
    $this->info($cantidad === 1 ? '1 anotación vencida borrada.' : "{$cantidad} anotaciones vencidas borradas.");
})->purpose('Borra las anotaciones de la lista de espera de días que ya pasaron (Sprint 8)');

Artisan::command('turnero:estado', function (EstadoDelSistema $estado) {
    $estilos = [EstadoDelSistema::OK => 'info', EstadoDelSistema::AVISO => 'comment', EstadoDelSistema::ERROR => 'error'];

    foreach ($estado->chequeos() as $chequeo) {
        $etiqueta = str_pad(strtoupper($chequeo['estado']), 5);
        $this->line("<{$estilos[$chequeo['estado']]}>{$etiqueta}</> {$chequeo['nombre']}: {$chequeo['detalle']}");
        if ($chequeo['ayuda']) {
            $this->line('        → '.$chequeo['ayuda']);
        }
    }

    $this->newLine();
    if (! $estado->todoBien()) {
        $this->error('Hay puntos para corregir (ERROR).');

        return 1;
    }

    $this->info('Todo listo para funcionar.');

    return 0;
})->purpose('Revisa la instalación: PHP, base de datos, permisos, emails y cron (Sprint 6)');
