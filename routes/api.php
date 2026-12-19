<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LocationController;
use App\Models\Unit;
use Illuminate\Http\Request;

Route::get('/ping', fn() => response()->json(['pong' => true]));

// lokasi
Route::get('/locations/regencies/{province}', [LocationController::class, 'regencies']);
Route::get('/locations/districts/{regency}',  [LocationController::class, 'districts']);
Route::get('/locations/villages/{district}',  [LocationController::class, 'villages']);

Route::get('/units', function (Request $r) {
    $classId = $r->query('unit_class_id');
    return Unit::when($classId, fn($q) => $q->where('unit_class_id', $classId))
        ->orderBy('name')->get(['id', 'name']);
});
