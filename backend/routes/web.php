<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'GameStore API - voir /api pour les routes disponibles.']);
});
