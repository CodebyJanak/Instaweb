<?php

use App\Http\Controllers\EditorController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Intake and progress
Route::get('/create', [SiteController::class, 'create'])->name('sites.create');
Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
Route::get('/sites/{site}', [SiteController::class, 'show'])->name('sites.show');
Route::get('/sites/{site}/status', [SiteController::class, 'status'])->name('sites.status');
Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');
Route::post('/sites/{site}/questions/{question}', [QuestionController::class, 'answer'])->name('questions.answer');
Route::post('/sites/{site}/retry', [EditorController::class, 'retry'])->name('sites.retry');

// Editor
Route::get('/sites/{site}/edit', [EditorController::class, 'edit'])->name('sites.edit');
Route::get('/sites/{site}/preview', [EditorController::class, 'preview'])->name('sites.preview');
Route::get('/sites/{site}/media/{source}', [PublicSiteController::class, 'ownerMedia'])->name('sites.media');
Route::put('/sites/{site}/sections/{section}', [EditorController::class, 'update'])->name('sections.update');
Route::post('/sites/{site}/sections/{section}/regenerate', [EditorController::class, 'regenerate'])->name('sections.regenerate');
Route::patch('/sites/{site}/theme', [EditorController::class, 'theme'])->name('sites.theme');
Route::post('/sites/{site}/publish', [EditorController::class, 'publish'])->name('sites.publish');
Route::post('/sites/{site}/unpublish', [EditorController::class, 'unpublish'])->name('sites.unpublish');

// Public website
Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->name('public.site');
Route::get('/s/{slug}/media/{source}', [PublicSiteController::class, 'media'])->name('public.media');
