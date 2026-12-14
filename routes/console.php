<?php

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Services\StudentDuesBilling;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => AdminRecord::expireRegistrations())
    ->name('expire-student-registrations')->everyMinute();

Schedule::call(fn () => AdminRecord::expireTeamRegistrations())
    ->name('expire-team-registrations')->everyMinute();

Schedule::call(function () {
    StudentDuesBilling::ensureMonthly();
    StudentDuesBilling::publishReady();
})->name('publish-student-dues')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => AdminStudentAccount::purgeExpiredPendingAccess())
    ->name('purge-expired-pending-student-access')->everyFifteenMinutes();
