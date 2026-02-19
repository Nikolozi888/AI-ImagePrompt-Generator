<?php

use App\Http\Controllers\ImageGenerationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/image-generations', [ImageGenerationController::class, 'index']);
Route::post('/generate-prompt', [ImageGenerationController::class, 'generatePrompt']);
