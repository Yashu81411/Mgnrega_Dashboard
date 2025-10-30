<?php

use Illuminate\Support\Facades\Route;
use App\Models\MgnregaPerformance;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\MgnregaController;
use App\Http\Controllers\Controller;

Route::get('/', [MgnregaController::class, 'index'])->name('index');
Route::get('/get-districts', [MgnregaController::class, 'getDistrictsByState']);
Route::get('/performance', [MgnregaController::class, 'showPerformance'])->name('mgnrega.performance');
Route::get('/performance/{district_id}', [MgnregaController::class, 'show'])->name('showPerformance');




