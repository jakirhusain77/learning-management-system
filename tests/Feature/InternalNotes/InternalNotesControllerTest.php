<?php

namespace Tests\Feature\InternalNotes;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class InternalNotesControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatStudentInternalNotesStoreIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $response = $this->post(route('internal_notes.store', $student->id), [
            'notes' => 'lorem ipsum dolor',
            'student_id' => $student->id,
            'created_by' => User::factory()
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.notes'));
        $this->assertEquals(
            'Student Internal Notes created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            'lorem ipsum dolor',
            $response->json('data.notes.notes')
        );

        $this->assertEquals(
            $student->id,
            $response->json('data.notes.student_id')
        );

        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentInternalNotesFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $response_1 = $this->post(route('internal_notes.store', $student->id), [
            'notes' => 'lorem ipsum dolor',
            'student_id' => $student->id,
            'created_by' => User::factory()
        ]);
        $response = $this->get(route('internal_notes.show', $student->id));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function itChecksThatStudentInternalNotesUpdateIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $response_1 = $this->post(route('internal_notes.store', $student->id), [
            'notes' => 'lorem ipsum dolor',
            'student_id' => $student->id,
            'created_by' => User::factory()
        ]);
        $response = $this->put(
            route('internal_notes.update', $response_1->json('data.notes.id')),
            [
                'notes' => 'Lorem 2222 ipsum'
            ]
        );

        $response->assertStatus(200);
        $this->assertEquals(
            'Lorem 2222 ipsum',
            $response->json('data.notes.notes')
        );

        $this->assertEquals(1, $response->json('data.notes.is_edited'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentInternalNotesDeleteIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $response_1 = $this->post(route('internal_notes.store', $student->id), [
            'notes' => 'lorem ipsum dolor',
            'student_id' => $student->id,
            'created_by' => User::factory()
        ]);
        $response = $this->delete(
            route('internal_notes.destroy', $response_1->json('data.notes.id'))
        );

        $response->assertStatus(200);
        $this->assertNotNull('deleted_at');
        $this->assertEquals(
            'Internal Notes deleted successfully',
            $response->json('message')
        );
    }
}
