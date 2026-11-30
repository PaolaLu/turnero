<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaManifestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('inicio');

// Manifest de la PWA (app instalable en celular y compu)
Route::get('/manifest.webmanifest', PwaManifestController::class)->name('pwa.manifest');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Panel del administrador del negocio
Route::middleware(['auth', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/negocio', 'admin.negocio')->name('negocio');
    Route::view('/servicios', 'admin.servicios')->name('servicios');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
