<?php

use App\Http\Controllers\HomeHeroController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Middleware\EnsureStudent;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/jadwal', [PublicSiteController::class, 'schedules'])->name('public.schedules');
Route::get('/turnamen', [PublicSiteController::class, 'tournaments'])->name('public.tournaments');
Route::get('/pelatih', [PublicSiteController::class, 'coaches'])->name('public.coaches');
Route::get('/prestasi', [PublicSiteController::class, 'achievements'])->name('public.achievements');
Route::get('/media/hero-beranda', [HomeHeroController::class, 'photo'])->withoutMiddleware('web')->name('public.hero.photo');
Route::get('/turnamen/{id}', [PublicSiteController::class, 'showTournament'])
    ->whereNumber('id')
    ->name('public.tournaments.show');
Route::post('/turnamen/{id}/daftar', [PublicSiteController::class, 'submitTeamRegistration'])
    ->whereNumber('id')
    ->middleware('throttle:10,1')
    ->name('public.tournaments.register');
Route::get('/daftar-siswa', [PublicSiteController::class, 'registrationForm'])->name('public.registrations.create');
Route::redirect('/daftar-siswa.html', '/daftar-siswa', 301);
Route::post('/pendaftaran', [PublicSiteController::class, 'submitRegistration'])
    ->middleware('throttle:10,1')
    ->name('public.registrations.store');
Route::get('/live/version', [PublicSiteController::class, 'liveVersion'])
    ->middleware('throttle:120,1')
    ->name('public.live-version');
Route::get('/media/{section}/{id}', [PublicSiteController::class, 'publicCover'])
    ->withoutMiddleware('web')
    ->whereNumber('id')
    ->name('public.cover');

Route::get('/login', [StudentPortalController::class, 'showLogin'])->name('login');
Route::post('/login', [StudentPortalController::class, 'login'])
    ->middleware('throttle:student-login')
    ->name('login.submit');
Route::post('/logout', [StudentPortalController::class, 'logout'])->name('logout');

Route::middleware(EnsureStudent::class)->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [StudentPortalController::class, 'index'])->name('index');
    Route::get('/live/version', [StudentPortalController::class, 'liveVersion'])->name('live-version');
    Route::get('/password', [StudentPortalController::class, 'showPasswordSetup'])->name('password.setup');
    Route::post('/password', [StudentPortalController::class, 'updatePassword'])->name('password');
    Route::post('/profile', [StudentPortalController::class, 'updateProfile'])->name('profile.update');
    Route::get('/photo', [StudentPortalController::class, 'photo'])->name('photo');
    Route::post('/dues/{id}/receipt', [StudentPortalController::class, 'uploadDuesReceipt'])
        ->whereNumber('id')
        ->name('dues.receipt');
    Route::get('/dues/{id}/receipt', [StudentPortalController::class, 'duesReceipt'])
        ->whereNumber('id')
        ->name('dues.receipt.show');
});

require __DIR__.'/admin.php';
