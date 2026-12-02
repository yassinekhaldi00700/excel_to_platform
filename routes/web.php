<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SituationController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\YearController;
use Illuminate\Support\Facades\Route;

/*
| Roles
|   admin   : everything
|   editor  : Fichier Global (view + edit), export, situation
|   cashier : payments (manual + batch), situation
|   viewer  : situation (statement by matricule) only
*/

// Home page depends on the role
Route::get('/', fn () => redirect()->route(auth()->user()->homeRoute()))->middleware('auth')->name('home');

Route::middleware('auth')->group(function () {
    // ---- All roles ----
    Route::get('/situation', [SituationController::class, 'index'])->name('situation.index');
    Route::post('/annee/selection', [YearController::class, 'select'])->name('years.select');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ---- Admin only ----
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/etudiants/nouveau', [StudentController::class, 'create'])->name('students.create');
        Route::post('/etudiants', [StudentController::class, 'store'])->name('students.store');
        Route::delete('/etudiants/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        Route::get('/annees', [YearController::class, 'index'])->name('years.index');
        Route::post('/annees', [YearController::class, 'store'])->name('years.store');
        Route::post('/annees/{year}/courante', [YearController::class, 'makeCurrent'])->name('years.current');
        Route::post('/annees/{year}/cloture', [YearController::class, 'toggleClose'])->name('years.close');
        Route::delete('/annees/{year}', [YearController::class, 'destroy'])->name('years.destroy');
        Route::get('/annees/{year}/import', [YearController::class, 'importForm'])->name('years.import');
        Route::post('/annees/{year}/import', [YearController::class, 'importUpload'])->name('years.import.upload');
        Route::post('/annees/{year}/import/lancer', [YearController::class, 'importRun'])->name('years.import.run');

        Route::resource('utilisateurs', UserController::class)->except('show')
            ->parameters(['utilisateurs' => 'user'])->names('users');

        Route::get('/journal', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::get('/journal/{log}', [ActivityLogController::class, 'show'])->name('logs.show');
    });

    // ---- Admin + editor : Fichier Global ----
    Route::middleware('role:admin,editor')->group(function () {
        Route::get('/etudiants', [StudentController::class, 'index'])->name('students.index');
        Route::get('/etudiants/export', [StudentController::class, 'export'])->name('students.export');
        Route::get('/etudiants/{student}/modifier', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('/etudiants/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::get('/etudiants/{student}', [StudentController::class, 'show'])->name('students.show');
    });

    // ---- Admin + cashier : payments ----
    Route::middleware('role:admin,cashier')->group(function () {
        Route::get('/paiements', [PaymentController::class, 'index'])->name('payments.index');
        Route::post('/paiements/etudiant/{student}', [PaymentController::class, 'store'])->name('payments.store');
        Route::delete('/paiements/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
        Route::get('/paiements/lot', [PaymentController::class, 'batchForm'])->name('payments.batch');
        Route::post('/paiements/lot', [PaymentController::class, 'batchPreview'])->name('payments.batch.preview');
        Route::post('/paiements/lot/valider', [PaymentController::class, 'batchConfirm'])->name('payments.batch.confirm');
        Route::get('/paiements/modele', [PaymentController::class, 'template'])->name('payments.template');
    });
});

require __DIR__.'/auth.php';
