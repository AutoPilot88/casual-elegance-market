<?php

use App\Http\Controllers\Shop\CatalogController;
use App\Http\Controllers\Shop\EventController;
use App\Http\Controllers\Shop\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('shop')->group(function () {
    Route::get('config', [CatalogController::class, 'config']);
    Route::get('home', [CatalogController::class, 'home']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('catalog', [CatalogController::class, 'catalog']);
    Route::get('categories/{slug}', [CatalogController::class, 'category']);
    Route::get('products', [CatalogController::class, 'products']);
    Route::get('products/{slug}', [CatalogController::class, 'product']);
    Route::get('contacts', [CatalogController::class, 'contacts']);
    Route::get('pages/{slug}', [CatalogController::class, 'page']);

    Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:orders');
    Route::post('events', [EventController::class, 'store'])->middleware('throttle:events');
});
