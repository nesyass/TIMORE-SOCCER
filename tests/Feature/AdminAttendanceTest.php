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

    public function test_class_transfer_moves_today_roster_and_preserves_past_classes_and_status(): void
    {
        // WIT has already entered the next day while Jakarta is still on the 11th.
        $this->travelTo(Carbon::parse('2026-12-11 15:30:00', 'UTC'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = $this->student('Shinji Audit', 'U-10');
        $url = '/admin/attendances';
        $today = '2026-12-12';
        $yesterday = '2026-12-11';
        $this->schedule('U-10', $today);
        $this->schedule('U-10', $yesterday);
        $this->schedule('U-12', $today);
        $this->schedule('U-15', $today);

        $this->post($url, ['class' => 'U-10', 'date' => $today, 'statuses' => [$student->id => 'present']])
            ->assertSessionHasNoErrors();
        $this->post(route('admin.students.class.move', $student), ['age' => 12, 'from_group' => 'U-10'])
            ->assertSessionHasNoErrors();

        $this->get($url.'?class=U-10&date='.$today)->assertOk()->assertDontSee('Shinji Audit');
        $this->get($url.'?class=U-12&date='.$today)->assertOk()->assertSee('Shinji Audit')
            ->assertSee('name="statuses['.$student->id.']" value="present" checked', false);
        $this->get($url.'?class=U-10&date='.$yesterday)->assertOk()->assertSee('Shinji Audit');
        $this->get($url.'?class=U-12&date='.$yesterday)->assertOk()->assertDontSee('Shinji Audit');
        $this->post($url, ['class' => 'U-10', 'date' => $today, 'statuses' => [$student->id => 'absent']])
            ->assertSessionHasErrors('statuses');
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $student->id, 'date' => $today,
            'attendance_class_age' => 12, 'status' => 'present']);
        $this->post($url, ['class' => 'U-10', 'date' => $yesterday, 'statuses' => [$student->id => 'sick']])
            ->assertSessionHasNoErrors();

        $this->put('/admin/students/'.$student->id, ['title' => $student->title, 'status' => 'active', 'group' => 'U-15'])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('student_class_assignments')->where('student_id', $student->id)->count());
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $student->id, 'date' => $today,
            'attendance_class_age' => 15, 'status' => 'present']);
        $this->assertDatabaseHas('records', ['section' => 'attendances', 'student_id' => $student->id, 'date' => $yesterday,
            'attendance_class_age' => 10, 'status' => 'sick']);

        $this->travel(1)->day();
        $this->put('/admin/students/'.$student->id, ['title' => $student->title, 'status' => 'inactive', 'group' => 'U-15'])
            ->assertSessionHasNoErrors();
        $this->get($url.'?class=U-15')->assertOk()->assertDontSee('Shinji Audit');
        $this->get($url.'?class=U-15&date='.$today)->assertOk()->assertSee('Shinji Audit');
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

        foreach (['2026-12-03', '2026-12-09', '2026-12-17'] as $date) {
            $this->get('/admin/attendances?class=U-10&date='.$date)->assertOk()
                ->assertSee('Tidak ada sesi latihan aktif')->assertDontSee('Simpan presensi');
            $this->post('/admin/attendances', ['date' => $date] + $fields)->assertSessionHasErrors('date');
        }
        $this->assertDatabaseMissing('records', ['section' => 'attendances']);
        $this->post('/admin/attendances', ['date' => '2026-12-10'] + $fields)->assertSessionHasNoErrors();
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
