<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_attendance_is_saved_by_student_and_date_and_visible_to_its_owner(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 12:00:00', 'UTC'));
        $date = '2026-12-07';
        $this->schedule('U-10', $date);
        $first = $this->student('Siswa Satu', 'U-10');
        $second = $this->student('Siswa Dua', 'U10');
        $other = $this->student('Siswa Kelas Lain', 'U-12');
        $url = '/admin/attendances';

        $this->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->post($url, [])->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get($url.'?class=U-10&date='.$date)->assertOk()->assertSee('Senin, 07 Desember 2026')
            ->assertSee('Siswa Satu')->assertSee('Siswa Dua')->assertDontSee('Siswa Kelas Lain')
            ->assertSee('name="statuses['.$first->id.']" value="absent" checked', false);
        $fields = ['class' => 'U-10', 'date' => $date];
        $this->post($url, $fields + ['statuses' => [$first->id => '']])->assertSessionHasErrors('statuses');
        $this->post($url, ['date' => '2026-12-08'] + $fields + ['statuses' => [$first->id => 'present']])->assertSessionHasErrors('date');
        $this->post($url, $fields + ['statuses' => [$first->id => 'other']])->assertSessionHasErrors('statuses.'.$first->id);
        $this->post($url, $fields + ['statuses' => [$first->id => 'present', $other->id => 'present']])->assertSessionHasErrors('statuses');
        $this->assertDatabaseMissing('records', ['section' => 'attendances']);

        $this->post($url, $fields + ['statuses' => [$first->id => 'present', $second->id => 'absent']])->assertSessionHasNoErrors();
        $this->post($url, $fields + ['statuses' => [$first->id => 'sick', $second->id => '']])->assertSessionHasNoErrors();
        $this->assertSame(2, AdminRecord::where('section', 'attendances')->count());
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $first->id, 'date' => $date, 'status' => 'sick']);
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $second->id, 'date' => $date, 'status' => 'absent']);
        $this->get($url.'?class=U-10&date='.$date)->assertOk()->assertSee('2 dari 2 tercatat')
            ->assertSee('name="statuses['.$first->id.']" value="sick" checked', false);

        AdminStudentAccount::issueFor($first);
        $first->account()->update(['must_change_password' => false]);
        $this->actingAs($first->account()->sole(), 'student')->get('/portal?tab=absensi')->assertOk()
            ->assertViewHas('attendances', fn ($records) => $records->count() === 1 && $records->first()->status === 'sick')
            ->assertViewHas('attendanceSummary', fn ($summary) => $summary['sick'] === 1 && $summary['absent'] === 0);
    }

    public function test_class_transfer_moves_current_week_and_preserves_past_weeks_and_status(): void
    {
        // WIT has already entered the next day while Jakarta is still on the 11th.
        $this->travelTo(Carbon::parse('2026-12-11 15:30:00', 'UTC'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = $this->student('Shinji Audit', 'U-10');
        $url = '/admin/attendances';
        $today = '2026-12-12';
        $previousWeek = '2026-12-06';
        $this->schedule('U-10', $today);
        $this->schedule('U-10', $previousWeek);
        $this->schedule('U-12', $today);
        $this->schedule('U-15', $today);

        $this->post($url, ['class' => 'U-10', 'date' => $today, 'statuses' => [$student->id => 'present']])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.students.class.move', $student), ['age' => 12, 'from_group' => 'U-10'])
            ->assertSessionHasNoErrors();

        $this->get($url.'?class=U-10&date='.$today)->assertOk()->assertDontSee('Shinji Audit');
        $this->get($url.'?class=U-12&date='.$today)->assertOk()->assertSee('Shinji Audit')
            ->assertSee('name="statuses['.$student->id.']" value="present" checked', false);
        $this->get($url.'?class=U-10&date='.$previousWeek)->assertOk()->assertSee('Shinji Audit');
        $this->get($url.'?class=U-12&date='.$previousWeek)->assertOk()->assertDontSee('Shinji Audit');
        $this->post($url, ['class' => 'U-10', 'date' => $today, 'statuses' => [$student->id => 'absent']])
            ->assertSessionHasErrors('statuses');
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $student->id, 'date' => $today,
            'attendance_class_age' => 12, 'status' => 'present']);
        $this->post($url, ['class' => 'U-10', 'date' => $previousWeek, 'statuses' => [$student->id => 'sick']])
            ->assertSessionHasNoErrors();

        $this->put('/admin/students/'.$student->id, ['title' => $student->title, 'status' => 'active', 'group' => 'U-15'])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('student_class_assignments')->where('student_id', $student->id)->count());
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $student->id, 'date' => $today,
            'attendance_class_age' => 15, 'status' => 'present']);
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $student->id, 'date' => $previousWeek,
            'attendance_class_age' => 10, 'status' => 'sick']);

        $this->travel(1)->day();
        $this->put('/admin/students/'.$student->id, ['title' => $student->title, 'status' => 'inactive', 'group' => 'U-15'])
            ->assertSessionHasNoErrors();
        $this->get($url.'?class=U-15')->assertOk()->assertDontSee('Shinji Audit');
        $this->get($url.'?class=U-15&date='.$today)->assertOk()->assertSee('Shinji Audit');
    }

    public function test_transfer_uses_monday_boundary_and_portal_keeps_both_classes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        DB::table('student_classes')->insertOrIgnore(['age'=>8]);
        $student = $this->student('Alya', 'U-8');
        foreach (['U-8','U-10'] as $group) {
            foreach (['2026-12-06','2026-12-07','2026-12-08'] as $day) $this->schedule($group, $day);
        }
        foreach (['2026-12-13', '2026-12-14'] as $date) {
            $this->post('/admin/attendances', ['class'=>'U-8','date'=>$date,'statuses'=>[$student->id=>'present']])
                ->assertSessionHasNoErrors();
        }
        $this->post(route('admin.students.class.move', $student), ['age'=>10,'from_group'=>'U-8'])->assertSessionHasNoErrors();
        foreach (['2026-12-07'=>8,'2026-12-13'=>8,'2026-12-14'=>10,'2026-12-15'=>10] as $date=>$age) {
            foreach ([8,10] as $class) {
                $this->get("/admin/attendances?class=U-$class&date=$date")->assertOk()
                    ->assertViewHas('students', fn ($rows) => $rows->contains($student->id) === ($age === $class));
            }
        }
        $this->post('/admin/attendances', ['class'=>'U-10','date'=>'2026-12-13','statuses'=>[$student->id=>'absent']])
            ->assertSessionHasErrors('statuses');
        $this->travel(1)->week();
        $this->get('/admin/attendances?class=U-10&date=2026-12-21')->assertSee('Alya');
        AdminStudentAccount::issueFor($student->refresh());
        $student->account()->update(['must_change_password'=>false]);
        $this->actingAs($student->account()->sole(), 'student')->get('/portal?tab=absensi')->assertOk()
            ->assertViewHas('attendances', fn ($rows) => $rows->pluck('attendance_class_age')->all() === [10,8])
            ->assertViewHas('matchingSchedules', fn ($rows) => $rows->count() === 3 && $rows->every(fn ($row) => $row->scheduleGroup() === 'U-10'));
    }

    public function test_transfer_does_not_invent_training_on_a_day_only_the_old_class_trained(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = $this->student('Alya', 'U-10');
        $this->schedule('U-10', '2026-12-14');
        $this->post('/admin/attendances', ['class'=>'U-10','date'=>'2026-12-14','statuses'=>[$student->id=>'sick']])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.students.class.move', $student), ['age'=>12,'from_group'=>'U-10'])->assertSessionHasNoErrors();
        $this->get('/admin/attendances?class=U-10&date=2026-12-14')->assertDontSee('Alya');
        $this->get('/admin/attendances?class=U-12&date=2026-12-14')->assertViewHas('hasTraining',false)
            ->assertViewHas('students', fn ($rows) => $rows->contains($student->id));
        $this->assertDatabaseHas('records', ['section'=>'attendances','student_id'=>$student->id,
            'date'=>'2026-12-14','attendance_class_age'=>10,'status'=>'sick']);
    }

    public function test_database_rejects_wrong_record_types_and_daily_attendance_without_date(): void
    {
        $student = $this->student('Siswa Audit', 'U-10');
        $coach = AdminRecord::create(['section' => 'coaches', 'title' => 'Pelatih Audit', 'status' => 'active']);
        $invalidWrites = [
            fn () => DB::table('student_class_assignments')->insert(['student_id' => $coach->id, 'class_age' => 10, 'effective_on' => '2026-12-11', 'active' => true]),
            fn () => DB::table('student_class_assignments')->insert(['student_id' => $student->id, 'class_age' => 999, 'effective_on' => '2026-12-11', 'active' => true]),
            fn () => AdminRecord::create(['section' => 'attendances', 'title' => 'Salah tipe', 'status' => 'present', 'date' => '2026-12-11', 'student_id' => $coach->id]),
            fn () => AdminRecord::create(['section' => 'attendances', 'title' => 'Tanpa tanggal', 'status' => 'present', 'student_id' => $student->id, 'payload' => ['daily' => true]]),
        ];
        foreach ($invalidWrites as $write) {
            try {
                $write();
                $this->fail('Database accepted an invalid relationship or attendance row.');
            } catch (QueryException $error) {
                $this->assertContains($error->errorInfo[1], [1452, 3819]);
            }
        }
    }

    public function test_existing_legacy_mark_is_reused_and_counts_once_in_the_portal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-11 12:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = $this->student('Siswa dari catatan lama', 'U-10');
        $this->schedule('U-10', '2026-12-11');
        $legacy = AdminRecord::create([
            'section' => 'attendances', 'title' => 'Catatan latihan', 'student_id' => $student->id, 'date' => '2026-12-11', 'status' => 'excused',
        ]);
        $this->get('/admin/attendances?class=U-10&date=2026-12-11')->assertOk()
            ->assertSee('name="statuses['.$student->id.']" value="excused" checked', false);
        $this->post('/admin/attendances', ['class' => 'U-10', 'date' => '2026-12-11', 'statuses' => [$student->id => 'present']])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('records', ['id' => $legacy->id, 'daily_attendance_student_id' => $student->id, 'status' => 'present']);
        $this->assertSame(1, AdminRecord::where('section', 'attendances')->count());

        // Historical imports can contain an additional raw record, which must not inflate the portal totals.
        AdminRecord::create([
            'section' => 'attendances', 'title' => 'Salinan lama', 'student_id' => $student->id, 'date' => '2026-12-11', 'status' => 'absent',
        ]);
        AdminStudentAccount::issueFor($student);
        $student->account()->update(['must_change_password' => false]);
        $this->actingAs($student->account()->sole(), 'student')->get('/portal?tab=absensi')->assertOk()
            ->assertViewHas('attendanceSummary', fn ($summary) => $summary['total'] === 1 && $summary['present'] === 1);
    }

    public function test_attendance_requires_an_active_class_session_on_that_date(): void
    {
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = $this->student('Kala Audit', 'U-10');
        $schedule = $this->schedule('U-10', '2026-12-10');
        $this->schedule('U-12', '2026-12-09');
        $schedule->scheduleHolidays()->create(['session_date' => '2026-12-17', 'reason' => 'Libur']);
        $fields = ['class' => 'U-10', 'statuses' => [$student->id => 'present']];

        foreach (['2026-12-09', '2026-12-17'] as $date) {
            $this->get('/admin/attendances?class=U-10&date='.$date)->assertOk()
                ->assertSee('Tidak ada sesi latihan aktif')->assertDontSee('Simpan presensi');
            $this->post('/admin/attendances', ['date' => $date] + $fields)->assertSessionHasErrors('date');
        }
        $this->assertDatabaseMissing('records', ['section' => 'attendances']);
        $this->post('/admin/attendances', ['date' => '2026-12-10'] + $fields)->assertSessionHasNoErrors();
    }

    public function test_weekly_sessions_are_available_for_backfill_only_after_activation(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        DB::table('student_classes')->insertOrIgnore(['age'=>8]);
        $student = $this->student('Alya', 'U-8');
        $session = $this->schedule('U-8', '2026-12-15');
        $this->schedule('U-8', '2026-12-25');
        $session->scheduleHolidays()->create(['session_date'=>'2026-12-01','reason'=>'Libur']);
        $form = ['class'=>'U-8','statuses'=>[$student->id=>'present']];
        foreach (['2026-12-08','2026-11-24','2026-12-15','2026-12-22'] as $date) {
            $this->get('/admin/schedules?date='.$date)->assertOk()
                ->assertViewHas('sessions', fn ($rows) => $rows->count() === 1 && $rows->first()[0]->is($session));
        }
        foreach (['2026-12-01','2026-12-09','2026-12-11','2026-12-22'] as $date) {
            $this->post('/admin/attendances', $form + ['date'=>$date])->assertSessionHasErrors('date');
        }
        $this->get('/admin/attendances?class=U-8&date=2026-12-08')->assertOk()->assertSee('Simpan presensi');
        $this->assertDatabaseMissing('records', ['section'=>'attendances']);
        $this->post('/admin/attendances', $form + ['date'=>'2026-12-08'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('records', ['section'=>'attendances','student_id'=>$student->id,
            'date'=>'2026-12-08','attendance_class_age'=>8,'status'=>'present']);
    }

    public function test_weekly_picker_and_edit_mode_follow_the_saved_session(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = $this->student('Dina', 'U-10');
        $this->schedule('U-10', '2026-12-15');
        $this->schedule('U-10', '2026-12-14');
        $url = '/admin/attendances?class=U-10&date=2026-12-08';
        $this->get($url)->assertOk()->assertSee('Simpan presensi')->assertDontSee('Edit presensi')
            ->assertViewHas('weeklyDates', fn ($dates) => isset($dates['2026-12-15'], $dates['2026-12-08'], $dates['2026-12-01'])
                && collect(array_keys($dates))->every(fn ($d) => Carbon::parse($d)->isTuesday() && $d <= '2026-12-16'));
        $this->assertDatabaseMissing('records', ['section'=>'attendances']);
        $form = ['class'=>'U-10', 'date'=>'2026-12-08'];
        $this->post('/admin/attendances', $form + ['statuses'=>[$student->id=>'sick']])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Edit presensi')->assertDontSee('Simpan presensi')
            ->assertSee('class="attendance-status-options" disabled', false)
            ->assertSee('value="sick" checked', false);
        $this->get('/admin/attendances?class=U-10&date=2026-12-15')->assertSee('Simpan presensi')->assertDontSee('Edit presensi');
        $this->get($url.'&edit=1')->assertSee('Simpan perubahan')->assertSee('Batal')
            ->assertDontSee('class="attendance-status-options" disabled', false);
        $this->post('/admin/attendances', $form + ['statuses'=>[$student->id=>'present']])->assertSessionHasNoErrors();
        $this->get($url)->assertSee('Edit presensi')->assertSee('value="present" checked', false);
        $this->assertSame(1, AdminRecord::whereSection('attendances')->count());
    }

    public function test_repeated_moves_use_only_the_class_effective_in_each_week(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        DB::table('student_classes')->insertOrIgnore(['age'=>8]);
        $kalla = $this->student('Kalla Firdaus', 'U-8');
        $kala = $this->student('Kala Firdaus', 'U-10');
        foreach ([8,10,12] as $age) {
            $this->schedule('U-'.$age, '2026-12-01');
            $this->schedule('U-'.$age, '2026-12-07');
        }
        $move = function ($from, $to) use ($kalla) {
            $this->post(route('admin.students.class.move', $kalla), ['age'=>$to, 'from_group'=>'U-'.$from])
                ->assertSessionHasNoErrors();
        };
        $move(8,10);
        $this->travel(1)->week();
        $move(10,8);
        $move(8,12);
        $this->travel(1)->week();
        $move(12,8);
        foreach (['2026-12-07'=>8,'2026-12-08'=>8,'2026-12-14'=>10,'2026-12-15'=>10,
            '2026-12-21'=>12,'2026-12-22'=>12,'2026-12-28'=>8,'2026-12-29'=>8] as $date=>$expected) {
            foreach ([8,10,12] as $age) {
                $this->get("/admin/attendances?date=$date&class=U-$age")->assertOk()
                    ->assertViewHas('students', fn ($rows) => $rows->contains($kalla->id) === ($age === $expected)
                        && $rows->contains($kala->id) === ($age === 10));
            }
        }
    }

    public function test_multiple_sessions_for_same_class_and_day_are_independent_and_synced_to_portal(): void
    {
        $this->travelTo(Carbon::parse('2026-12-16 12:00', 'Asia/Jayapura'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        DB::table('student_classes')->insertOrIgnore(['age' => 8]);

        $aca = $this->student('Aca', 'U-8');
        $date = '2026-12-16';
        $first = AdminRecord::create([
            'section' => 'schedules', 'title' => 'Latihan U8', 'status' => 'active', 'date' => $date,
            'payload' => ['group' => 'U-8', 'start_time' => '15:00', 'end_time' => '16:00', 'location' => 'Lapangan A'],
        ]);
        $second = AdminRecord::create([
            'section' => 'schedules', 'title' => 'Kiper Time', 'status' => 'active', 'date' => $date,
            'payload' => ['group' => 'U-8', 'start_time' => '17:00', 'end_time' => '18:00', 'location' => 'Lapangan B'],
        ]);

        // Both sessions appear independently on the training day overview.
        $this->get('/admin/schedules?date='.$date)->assertOk()
            ->assertViewHas('sessions', fn ($rows) => $rows->count() === 2 && $rows[0][2] === 0 && $rows[1][2] === 0)
            ->assertSee('schedule='.$first->id, false)
            ->assertSee('schedule='.$second->id, false);

        // Mark session 1 as excused (Izin).
        $this->post('/admin/attendances', [
            'class' => 'U-8', 'date' => $date, 'schedule' => $first->id, 'statuses' => [$aca->id => 'excused'],
        ])->assertSessionHasNoErrors();

        // Session 1 shows 1 marked; session 2 is still unmarked and open for entry.
        $this->get('/admin/schedules?date='.$date)->assertOk()
            ->assertViewHas('sessions', fn ($rows) => $rows->count() === 2 && $rows[0][2] === 1 && $rows[1][2] === 0);
        $this->get("/admin/attendances?class=U-8&date={$date}&schedule={$first->id}")->assertOk()
            ->assertSee('Edit presensi')->assertSee('value="excused" checked', false)
            ->assertSee('name="schedule"', false);
        $this->get("/admin/attendances?class=U-8&date={$date}&schedule={$second->id}")->assertOk()
            ->assertSee('Simpan presensi')->assertDontSee('Edit presensi')
            ->assertSee('Kiper Time');

        // Mark session 2 as present (Hadir).
        $this->post('/admin/attendances', [
            'class' => 'U-8', 'date' => $date, 'schedule' => $second->id, 'statuses' => [$aca->id => 'present'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, AdminRecord::where('section', 'attendances')->where('student_id', $aca->id)->count());
        $this->assertDatabaseHas('records', [
            'section' => 'attendances', 'student_id' => $aca->id, 'date' => $date,
            'daily_attendance_schedule_id' => $first->id, 'status' => 'excused', 'title' => 'Latihan U8',
        ]);
        $this->assertDatabaseHas('records', [
            'section' => 'attendances', 'student_id' => $aca->id, 'date' => $date,
            'daily_attendance_schedule_id' => $second->id, 'status' => 'present', 'title' => 'Kiper Time',
        ]);

        // Student portal dashboard & absensi tab reflect both sessions (1 of 2 present = 50%).
        AdminStudentAccount::issueFor($aca);
        $aca->account()->update(['must_change_password' => false]);
        $account = $aca->account()->sole();

        $versionBefore = $this->actingAs($account, 'student')->get('/portal/live/version')->assertOk()->json('version');
        $this->actingAs($account, 'student')->get('/portal')->assertOk()
            ->assertSee('1 dari 2 sesi latihan')
            ->assertSee('50%')
            ->assertViewHas('attendanceSummary', fn ($summary) => $summary['total'] === 2 && $summary['present'] === 1 && $summary['excused'] === 1);
        $this->actingAs($account, 'student')->get('/portal?tab=absensi')->assertOk()
            ->assertSee('Latihan U8')->assertSee('15.00–16.00 WIT')
            ->assertSee('Kiper Time')->assertSee('17.00–18.00 WIT')
            ->assertViewHas('attendances', fn ($rows) => $rows->count() === 2);

        // Editing session 1 does not alter session 2 and updates portal live version.
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post('/admin/attendances', [
                'class' => 'U-8', 'date' => $date, 'schedule' => $first->id, 'statuses' => [$aca->id => 'absent'],
            ])->assertSessionHasNoErrors();

        $versionAfter = $this->actingAs($account, 'student')->get('/portal/live/version')->assertOk()->json('version');
        $this->assertNotSame($versionBefore, $versionAfter);
        $this->actingAs($account, 'student')->get('/portal?tab=absensi')->assertOk()
            ->assertViewHas('attendanceSummary', fn ($summary) => $summary['total'] === 2 && $summary['present'] === 1 && $summary['absent'] === 1 && $summary['excused'] === 0);

        // Moving to a class with only 1 session on that day aligns cleanly without unique-key collision.
        $this->schedule('U-10', $date);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.students.class.move', $aca), ['age' => 10, 'from_group' => 'U-8'])
            ->assertSessionHasNoErrors();
    }

    private function schedule(string $group, string $date): AdminRecord
    {
        return AdminRecord::create(['section' => 'schedules', 'title' => 'Latihan '.$group, 'status' => 'active',
            'date' => $date, 'payload' => ['group' => $group, 'start_time' => '15:00', 'end_time' => '16:00']]);
    }

    private function student(string $name, string $class): AdminRecord
    {
        return AdminRecord::create(['section' => 'students', 'title' => $name, 'status' => 'active', 'payload' => ['group' => $class]]);
    }
}
