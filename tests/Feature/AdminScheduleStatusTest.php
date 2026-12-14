<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminScheduleStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_device_day_matches_dashboard_and_schedule_while_attendance_uses_school_date(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-15 00:08:00', 'Asia/Jayapura'));
        $this->actingAs(\App\Models\User::factory()->create(['is_admin'=>true]));
        AdminRecord::create(['section'=>'schedules','title'=>'Sesi Senin','status'=>'active','date'=>'2026-12-14',
            'payload'=>['group'=>'U-10','start_time'=>'16:00','end_time'=>'17:00']]);
        AdminRecord::create(['section'=>'schedules','title'=>'Sesi dini hari','status'=>'active','date'=>'2026-12-15',
            'payload'=>['group'=>'U-10','start_time'=>'01:00','end_time'=>'01:45']]);
        $this->get('/admin')->assertOk()->assertDontSee('Sesi Senin')->assertSee('Sesi dini hari');
        $this->withUnencryptedCookie('admin_timezone','Asia/Jakarta');
        foreach (['/admin','/admin/schedules'] as $url) {
            $this->get($url)->assertOk()->assertSee('14:00 - 15:00')->assertSee('23:00 - 23:45')
                ->assertViewHas('sessions', fn ($rows) => $rows->pluck(3)->all() === ['2026-12-14','2026-12-15']);
        }
    }


    public function test_schedule_photo_and_holiday_are_managed_from_the_weekly_schedule(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $today = today('Asia/Jayapura')->toDateString();
        $tomorrow = today('Asia/Jayapura')->addDay()->toDateString();
        $nextWeek = today('Asia/Jayapura')->addWeek()->toDateString();

        $this->post('/admin/students/classes', ['age' => 17])->assertSessionHasNoErrors();
        $coach = AdminRecord::create(['section' => 'coaches', 'status' => 'active', 'title' => 'Pelatih Jadwal QA']);
        $inactive = AdminRecord::create(['section' => 'coaches', 'status' => 'inactive', 'title' => 'Pelatih Nonaktif QA']);
        $this->get('/admin/schedules')->assertOk()->assertSee('U17')->assertSee($coach->title)->assertDontSee($inactive->title);
        $this->post('/admin/schedules', ['group' => 'U-99'])->assertSessionHasErrors('group');
        $slot = ['title' => 'Latihan teknik dan koordinasi', 'coach_id' => $coach->id, 'group' => 'U-17', 'date' => $today, 'start_time' => '10:00', 'end_time' => '11:30', 'location' => 'Lapangan A'];
        $this->post('/admin/schedules', ['title' => '', 'location' => ' ', 'coach_id' => ''] + $slot)
            ->assertSessionHasErrors(['title', 'location', 'coach_id'])->assertSessionDoesntHaveErrors('cover');
        $this->post('/admin/schedules', ['coach_id' => $inactive->id] + $slot)->assertSessionHasErrors('coach_id');
        $this->post('/admin/schedules', ['end_time' => '09:00'] + $slot)->assertSessionHasErrors('end_time');
        $this->post('/admin/schedules', $slot + [
            'cover' => UploadedFile::fake()->image('latihan.jpg'),
        ])->assertSessionHasNoErrors();
        $schedule = AdminRecord::where('section', 'schedules')->sole();
        $this->assertSame($slot['title'], $schedule->title);
        $this->assertTrue($schedule->scheduleCoach->is($coach));
        $this->get('/')->assertOk()->assertSee($coach->title);
        $this->delete("/admin/coaches/{$coach->id}")->assertSessionHasErrors('coach_id');
        $this->assertSame('U-17', $schedule->payload['group']);
        $this->assertSame($today, $schedule->date->toDateString());
        $this->assertSame('Lapangan A', $schedule->payload['location']);
        $this->assertSame('10:00', $schedule->payload['start_time']);
        $this->assertStringContainsString('10.00–11.30 WIT · Lapangan A', $schedule->subtitle);
        $this->get("/admin/schedules/{$schedule->id}/cover")->assertOk();
        $cover = $schedule->payload['cover'];
        $this->put("/admin/schedules/{$schedule->id}", $slot)->assertSessionHasNoErrors();
        $this->assertSame($cover, $schedule->refresh()->payload['cover']);
        Storage::disk('local')->assertExists($cover);
        // Foto latihan opsional: bisa dihapus, dan jadwal tanpa foto tetap bisa disimpan serta tampil di beranda.
        $this->put("/admin/schedules/{$schedule->id}", ['remove_cover' => 1] + $slot)->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('cover', $schedule->refresh()->payload);
        Storage::disk('local')->assertMissing($cover);
        $this->put("/admin/schedules/{$schedule->id}", $slot)->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertSee($slot['title']);
        $this->get('/admin/schedule-changes')->assertNotFound();

        $url = "/admin/schedules/{$schedule->id}/session-status";
        $holiday = ['status' => 'holiday', 'session_date' => $today];
        $this->put($url, $holiday)->assertSessionHasErrors('reason');
        $this->put($url, $holiday + ['reason' => 'Lapangan sedang dirawat.'])->assertSessionHasNoErrors();
        $this->put($url, $holiday + ['reason' => 'Lapangan sedang diperbaiki.'])->assertSessionHasNoErrors();
        $this->put($url, ['status' => 'holiday', 'session_date' => $tomorrow, 'reason' => 'Penutupan lapangan.'])->assertSessionHasErrors('session_date');
        $this->put($url, ['status' => 'holiday', 'session_date' => $nextWeek, 'reason' => 'Penutupan lapangan.'])->assertSessionHasNoErrors();
        $this->put("/admin/schedules/{$schedule->id}", ['date' => $tomorrow] + $slot)->assertSessionHasErrors('date');
        $this->assertSame($today, $schedule->fresh()->date->toDateString());
        $this->assertDatabaseCount('schedule_holidays', 2);
        $this->assertSame('active', $schedule->refresh()->status);
        $this->get('/admin/schedules?status=holiday')->assertOk()->assertSee('Lapangan sedang diperbaiki.');
        $this->get('/admin')->assertOk()->assertSee('Lapangan sedang diperbaiki.')->assertDontSee('Isi presensi');
        $this->get('/admin/schedules?date='.$nextWeek)->assertOk()->assertSee('Penutupan lapangan.');

        $this->put($url, ['status' => 'regular', 'session_date' => $today])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('schedule_holidays', 1);
        $this->get('/admin')->assertOk()->assertDontSee('Lapangan sedang diperbaiki.')->assertSee('Isi presensi')
            ->assertSee(route('admin.attendances.index',['date'=>$today,'class'=>'U-17']));

        $this->post('/admin/schedules', ['title' => 'Latihan tanpa foto'] + $slot)->assertSessionHasNoErrors();
        $this->assertNull(data_get(AdminRecord::where('title', 'Latihan tanpa foto')->sole()->payload, 'cover'));
}
}
