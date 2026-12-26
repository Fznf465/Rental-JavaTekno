<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/layanan/{type}', [CatalogController::class, 'index'])
    ->where('type', 'mobil|bus')
    ->name('catalog.index');

Route::get('/kendaraan/{vehicle}', [CatalogController::class, 'show'])
    ->name('catalog.show');
