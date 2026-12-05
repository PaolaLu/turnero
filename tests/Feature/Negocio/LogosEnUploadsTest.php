<?php

use App\Models\Negocio;
use Illuminate\Support\Facades\File;

// Sprint 6, HU1 (decisión 0022): los logos viven en la carpeta pública "uploads",
// sin "php artisan storage:link" (Hostinger no permite enlaces simbólicos).

test('la URL del logo apunta a /uploads', function () {
    expect((new Negocio)->forceFill(['logo_path' => 'logos/abc.png'])->logoUrl())->toBe('/uploads/logos/abc.png')
        ->and((new Negocio)->logoUrl())->toBeNull()
        ->and(config('filesystems.disks.uploads.root'))->toBe(public_path('uploads'));
});

test('la migración copia un logo viejo de storage/app/public a uploads', function () {
    $ruta = 'logos/test-migracion-'.uniqid().'.png';
    File::ensureDirectoryExists(storage_path('app/public/logos'));
    File::put(storage_path('app/public/'.$ruta), 'imagen');
    Negocio::create(['nombre' => 'Lola'])->forceFill(['logo_path' => $ruta])->save();

    $migracion = require database_path('migrations/2026_12_06_000000_mover_logos_a_uploads.php');
    $migracion->up();

    expect(File::get(public_path('uploads/'.$ruta)))->toBe('imagen');

    File::delete([storage_path('app/public/'.$ruta), public_path('uploads/'.$ruta)]);
});
