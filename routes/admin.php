<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminDuesController;
use App\Http\Controllers\AdminDuesSettingsController;
use App\Http\Controllers\AdminScheduleStatusController;
use App\Http\Controllers\AdminStudentAccountController;
use App\Http\Controllers\AdminStudentClassController;
use App\Http\Controllers\AdminTournamentController;
use App\Http\Controllers\AdminRegistrationPaymentController;
use App\Http\Controllers\AdminRegistrationAccessController;
use App\Http\Controllers\HomeHeroController;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureAdmin;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/login', '/login')->name('login');
    Route::post('/login', fn () => redirect()->route('login'))->name('login.submit');

    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::view('/profile', 'admin.profile')->name('profile.edit');
        Route::put('/profile', [AdminAuthController::class, 'updateProfile'])->middleware('throttle:6,1')->name('profile.update');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::view('/settings', 'admin.settings')->name('settings');
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard.overview');
        Route::get('/registrations/payment-settings', [AdminRegistrationPaymentController::class, 'edit'])->name('registrations.payment-settings');
        Route::put('/registrations/payment-settings', [AdminRegistrationPaymentController::class, 'update'])->name('registrations.payment-settings.update');
        Route::get('/registrations/{id}/payment-instructions', [AdminRegistrationPaymentController::class, 'preview'])->whereNumber('id')->name('registrations.payment-instructions');
        Route::post('/registrations/{id}/instructions-sent', [AdminRegistrationPaymentController::class, 'markSent'])->whereNumber('id')->name('registrations.instructions-sent');
        Route::get('/registrations/{id}/access', [AdminRegistrationAccessController::class, 'show'])->whereNumber('id')->name('registrations.access');
        Route::post('/registrations/{id}/access/reissue', [AdminRegistrationAccessController::class, 'reissue'])->whereNumber('id')->name('registrations.access.reissue');
        Route::post('/registrations/{id}/access/sent', [AdminRegistrationAccessController::class, 'markSent'])->whereNumber('id')->name('registrations.access.sent');
        Route::get('/hero-beranda', [HomeHeroController::class, 'edit'])->name('home-hero.edit');
        Route::put('/hero-beranda', [HomeHeroController::class, 'update'])->name('home-hero.update');
        Route::get('/attendances', [AdminAttendanceController::class, 'index'])->name('attendances.index');
        Route::post('/attendances', [AdminAttendanceController::class, 'store'])->name('attendances.store');
        Route::get('/dues', [AdminDuesController::class, 'index'])->name('dues');
        Route::get('/dues/students/{studentId}/history', [AdminDuesController::class, 'history'])->whereNumber('studentId')->name('dues.history');
        Route::post('/dues/notices/read', [AdminDuesController::class, 'readNotice'])->name('dues.notices.read');
        Route::put('/dues/monthly', [AdminDuesSettingsController::class, 'monthly'])->name('dues.monthly');
        Route::get('/dues/settings', [AdminDuesSettingsController::class, 'edit'])->name('dues.settings');
        Route::put('/dues/settings', [AdminDuesSettingsController::class, 'update'])->name('dues.settings.update');
        Route::post('/dues/families', [AdminDuesSettingsController::class, 'family'])->name('dues.families');
        Route::post('/dues/adjustments/{section}', [AdminDuesSettingsController::class, 'adjustment'])->whereIn('section', ['students', 'registrations'])->name('dues.adjustment');
        Route::post('/dues/settings/publish', [AdminDuesSettingsController::class, 'publish'])->name('dues.settings.publish');
        Route::post('/dues/students/{studentId}/waive', [AdminDuesController::class, 'waive'])->whereNumber('studentId')->name('dues.waive');
        Route::post('/dues/generate', [AdminDuesController::class, 'generate'])->name('dues.generate');
        Route::post('/dues/{id}/pay', [AdminDuesController::class, 'pay'])->whereNumber('id')->name('dues.pay');
        Route::get('/dues/{id}/group-payment', [AdminDuesController::class, 'group'])->whereNumber('id')->name('dues.group');
        Route::post('/dues/{id}/group-payment', [AdminDuesController::class, 'payGroup'])->whereNumber('id')->name('dues.group.pay');
        Route::post('/dues/{id}/reject', [AdminDuesController::class, 'reject'])->whereNumber('id')->name('dues.reject');
        Route::get('/dues/{id}/receipt', [AdminDuesController::class, 'receipt'])->whereNumber('id')->name('dues.receipt');
        Route::put('/schedules/{id}/session-status', [AdminScheduleStatusController::class, 'update'])->whereNumber('id')->name('schedules.session-status');
        Route::get('/students/{id}/photo', [AdminController::class, 'studentPhoto'])->whereNumber('id')->name('students.photo');
        Route::get('/students/{id}/attendance', [AdminController::class,'attendanceHistory'])->whereNumber('id')->name('students.attendance');
        Route::get('/students/{id}/details', [AdminController::class, 'studentDetails'])->whereNumber('id')->name('students.details');
        Route::get('/students/{id}/documents/{document}', [AdminController::class, 'studentDocument'])
            ->whereNumber('id')->whereIn('document', ['dokumen_kk', 'dokumen_akta', 'dokumen_ijazah'])->name('students.documents');
        Route::post('/students/direct', [AdminStudentAccountController::class, 'storeStudent'])->name('students.direct.store');
        Route::post('/students/{id}/account/reset', [AdminStudentAccountController::class, 'reset'])->whereNumber('id')->middleware('throttle:6,1')->name('students.account.reset');
        Route::put('/students/{id}/account/username', [AdminStudentAccountController::class, 'rename'])->whereNumber('id')->name('students.account.username');
        Route::get('/students/classes', [AdminStudentClassController::class, 'index'])->name('students.classes');
        Route::post('/students/classes', [AdminStudentClassController::class, 'store'])->name('students.classes.store');
        Route::post('/students/classes/{age}/archive', [AdminStudentClassController::class, 'archive'])->whereNumber('age')->name('students.classes.archive');
        Route::post('/students/classes/{age}/restore', [AdminStudentClassController::class, 'restore'])->whereNumber('age')->name('students.classes.restore');
        Route::post('/students/{id}/class', [AdminStudentClassController::class, 'move'])->whereNumber('id')->name('students.class.move');
        Route::get('/tournaments/{id}', [AdminTournamentController::class, 'show'])->whereNumber('id')->name('tournaments.show');
        Route::post('/tournaments/{id}/state', [AdminTournamentController::class, 'updateState'])->whereNumber('id')->name('tournaments.state');
        Route::post('/tournaments/{id}/teams', [AdminTournamentController::class, 'storeTeam'])->whereNumber('id')->name('tournaments.teams.store');
        Route::get('/tournaments/{id}/teams/{team}/payment-instructions', [AdminTournamentController::class, 'instructions'])->whereNumber(['id', 'team'])->name('tournaments.teams.payment-instructions');
        Route::post('/tournaments/{id}/teams/{team}/instructions-sent', [AdminTournamentController::class, 'markSent'])->whereNumber(['id', 'team'])->name('tournaments.teams.instructions-sent');
        Route::post('/tournaments/{id}/teams/{team}/verify', [AdminTournamentController::class, 'verify'])->whereNumber(['id', 'team'])->name('tournaments.teams.verify');
        Route::get('/tournaments/{id}/teams/{team}/receipt', [AdminTournamentController::class, 'receipt'])->whereNumber(['id', 'team'])->name('tournaments.teams.receipt');
        $sections = array_keys(AdminController::SECTIONS);
        Route::get('/{section}/{id}/cover', [AdminController::class, 'cover'])->whereIn('section', \App\Models\AdminRecord::COVER_SECTIONS)->whereNumber('id')->name('cover');
        Route::get('/{section}', [AdminController::class, 'index'])->whereIn('section', $sections)->name('index');
        Route::post('/{section}', [AdminController::class, 'store'])->whereIn('section', $sections)->name('store');
        Route::put('/{section}/{id}', [AdminController::class, 'update'])->whereIn('section', $sections)->whereNumber('id')->name('update');
        Route::delete('/{section}/{id}', [AdminController::class, 'destroy'])->whereIn('section', $sections)->whereNumber('id')->name('destroy');
        Route::post('/registrations/{id}/verify', [AdminController::class,'verifyRegistration'])->whereNumber('id')->name('registrations.verify');
        Route::get('/registrations/{id}/receipt', [AdminController::class, 'registrationReceipt'])->whereNumber('id')->name('registrations.receipt');
        Route::get('/registrations/{id}/details', [AdminController::class, 'registrationDetails'])->whereNumber('id')->name('registrations.details');
        Route::get('/registrations/{id}/documents/{document}', [AdminController::class, 'registrationDocument'])
            ->whereNumber('id')->whereIn('document', ['dokumen_kk', 'dokumen_akta', 'dokumen_ijazah'])->name('registrations.documents');
    });
});
