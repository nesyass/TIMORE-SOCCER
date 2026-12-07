<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_attendance_is_saved_by_student_and_date_and_visible_to_its_owner(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 12:00:00', 'UTC'));
        $date = '2026-12-07';
        $first = $this->student('Siswa Satu', 'U-10');
        $second = $this->student('Siswa Dua', 'U10');
        $other = $this->student('Siswa Kelas Lain', 'U-12');
        $url = '/admin/attendances';

        $this->get($url)->assertRedirect('/admin/login');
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
        $this->actingAs($first->account()->sole(), 'student')->get('/portal?tab=absensi')->assertOk()
            ->assertViewHas('attendances', fn ($records) => $records->count() === 1 && $records->first()->status === 'sick')
            ->assertViewHas('attendanceSummary', fn ($summary) => $summary['sick'] === 1 && $summary['absent'] === 0);
    }

    private function student(string $name, string $class): AdminRecord
    {
        return AdminRecord::create(['section' => 'students', 'title' => $name, 'status' => 'active', 'payload' => ['group' => $class]]);
    }
}
