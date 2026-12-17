<?php

use App\Http\Controllers\Admin\McqController as AdminMcqController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/mcqs', [PublicController::class, 'mcqs'])->name('mcqs.index');
Route::post('/mcqs/{mcq}/answer', [PublicController::class, 'answer'])->middleware('throttle:30,1')->name('mcqs.answer');
Route::post('/mcqs/{mcq}/explanation', [PublicController::class, 'explanation'])->middleware('throttle:30,1')->name('mcqs.explanation');
Route::get('/subjects', [PublicController::class, 'subjects'])->name('subjects.index');
Route::get('/subjects/{subject:slug}', [PublicController::class, 'subject'])->name('subjects.show');
Route::get('/exams', [PublicController::class, 'exams'])->name('exams.index');
Route::get('/exams/{exam:slug}', [PublicController::class, 'exam'])->name('exams.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
    Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', fn () => redirect()->route('admin.mcqs.index'))->name('dashboard');
        Route::get('/taxonomy/{type?}', [TaxonomyController::class, 'index'])->where('type', 'fields|subjects|units')->name('taxonomy.index');
        Route::post('/taxonomy/{type}', [TaxonomyController::class, 'store'])->where('type', 'fields|subjects|units')->name('taxonomy.store');
        Route::put('/taxonomy/{type}/{id}', [TaxonomyController::class, 'update'])->where('type', 'fields|subjects|units')->name('taxonomy.update');
        Route::delete('/taxonomy/{type}/{id}', [TaxonomyController::class, 'destroy'])->where('type', 'fields|subjects|units')->name('taxonomy.destroy');
        Route::get('/taxonomy-data/{type}/{parent?}', [TaxonomyController::class, 'options'])->where('type', 'subjects|units')->name('taxonomy.options');
        Route::resource('mcqs', AdminMcqController::class)->except(['show']);
    });
});
