<?php

use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::get('/create', [SiteController::class, 'create'])->name('sites.create');
Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
Route::get('/sites/{site}', [SiteController::class, 'show'])->name('sites.show');
Route::get('/sites/{site}/status', [SiteController::class, 'status'])->name('sites.status');
Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');
Route::post('/sites/{site}/questions/{question}', [QuestionController::class, 'answer'])->name('questions.answer');
