<?php

namespace Tests\Feature;

use App\Models\AdminRecord;
use App\Models\AdminStudentAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_move_archive_and_restore_a_class(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $student = AdminRecord::create([
            'section' => 'students', 'title' => 'Siswa QA', 'status' => 'active',
            'payload' => ['group' => 'U-14', 'notes' => 'Catatan siswa'],
        ]);
        AdminStudentAccount::issueFor($student);
        $accountId = $student->account()->firstOrFail()->id;

        $this->get('/admin/students/classes')->assertOk()->assertSee('U15');
        $this->post('/admin/students/classes', ['age' => 17])->assertSessionHasNoErrors();
        $this->post('/admin/students/classes', ['age' => 17])->assertSessionHasErrors('age');
        $this->get('/admin/registrations')->assertOk()->assertSee('U17');
        $this->post("/admin/students/{$student->id}/class", ['from_group' => 'U-14', 'age' => 17])
            ->assertRedirect(route('admin.index', ['section' => 'students', 'class' => 'U-17']));
        $this->get('/admin/students?class=U-17')->assertOk()
            ->assertViewHas('records', fn ($records) => $records->total() === 1 && $records->first()->id === $student->id);
        $this->assertSame(['group' => 'U-17', 'notes' => 'Catatan siswa'], $student->refresh()->payload);
        $this->assertSame($accountId, $student->account()->firstOrFail()->id);

        $this->post('/admin/students/classes/17/archive')->assertSessionHasErrors('class');
        $this->post("/admin/students/{$student->id}/class", ['from_group' => 'U-14', 'age' => 12])->assertSessionHasErrors('age');
        $this->post("/admin/students/{$student->id}/class", ['from_group' => 'U-17', 'age' => 12])->assertSessionHasNoErrors();
        $this->post('/admin/students/classes/17/archive')->assertSessionHasNoErrors();
        $this->post('/admin/registrations', ['title' => 'Calon siswa QA', 'group' => 'U-17'])->assertSessionHasErrors('group');
        $this->post("/admin/students/{$student->id}/class", ['from_group' => 'U-12', 'age' => 17])->assertSessionHasErrors('age');
        $this->post('/admin/students/classes/17/restore')->assertSessionHasNoErrors();
        $this->post('/admin/registrations', ['title' => 'Calon siswa QA', 'group' => 'U-17'])->assertSessionHasNoErrors();
        $this->post('/admin/students/classes/17/archive')->assertSessionHasErrors('class');
    }
}
