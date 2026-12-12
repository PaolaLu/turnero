<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Negocio;
use App\Models\Servicio;
use App\Support\CodigoQr;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pantalla "Compartir mi negocio" del admin (Sprint 7, HU4).
 *
 * Muestra el link de la vidriera para copiar, su código QR para bajar o imprimir en un
 * cartel, y links directos por servicio (abren la reserva con ese servicio ya elegido).
 */
class CompartirController extends Controller
{
    public function show(): View
    {
        $servicios = Servicio::ofrecidos()->ordenados()->get();

        return view('admin.compartir', [
            'negocio' => Negocio::actual(),
            'link' => route('inicio'),
            'qr' => CodigoQr::svg(route('inicio'), 240),
            'servicios' => $servicios->map(fn (Servicio $servicio) => [
                'servicio' => $servicio,
                'link' => $this->linkDe($servicio),
            ]),
            'pngDisponible' => CodigoQr::pngDisponible(),
        ]);
    }

    /** Descarga el QR en SVG o PNG. Con ?servicio=ID, el del link directo a ese servicio. */
    public function descargar(Request $request, string $formato): Response
    {
        abort_unless(in_array($formato, ['svg', 'png'], true), 404);
        abort_if($formato === 'png' && ! CodigoQr::pngDisponible(), 404);

        $servicio = $this->servicioPedido($request);
        $link = $servicio ? $this->linkDe($servicio) : route('inicio');
        $archivo = 'qr-'.Str::slug(Negocio::actual()->nombre ?: 'turnero').($servicio ? '-'.Str::slug($servicio->nombre) : '').'.'.$formato;

        return response(
            $formato === 'svg' ? CodigoQr::svg($link, 800) : CodigoQr::png($link),
            200,
            [
                'Content-Type' => $formato === 'svg' ? 'image/svg+xml' : 'image/png',
                'Content-Disposition' => 'attachment; filename="'.$archivo.'"',
            ],
        );
    }

    /** Cartel A4 para imprimir y pegar en el local. Con ?servicio=ID, el de ese servicio. */
    public function cartel(Request $request): View
    {
        $servicio = $this->servicioPedido($request);
        $link = $servicio ? $this->linkDe($servicio) : route('inicio');

        return view('admin.cartel', [
            'negocio' => Negocio::actual(),
            'servicio' => $servicio,
            'link' => $link,
            // El link sin "https://" se lee mejor impreso.
            'linkCorto' => preg_replace('#^https?://#', '', rtrim($link, '/')),
            'qr' => CodigoQr::svg($link, 600),
        ]);
    }

    private function linkDe(Servicio $servicio): string
    {
        return route('reservar', ['servicio' => $servicio->id]);
    }

    /** Servicio de ?servicio=ID; 404 si no existe o no se ofrece al público. */
    private function servicioPedido(Request $request): ?Servicio
    {
        if (! $request->filled('servicio')) {
            return null;
        }

        return Servicio::ofrecidos()->findOrFail($request->integer('servicio'));
    }
}
