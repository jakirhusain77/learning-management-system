<?php

namespace Tests\Feature\NPS;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class NPSFormControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function ItListsAllNPSInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        NPSForm::factory()->create([
            'survey_type' => 'one_month'
        ]);
        NPSForm::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('nps.index'));
        $response->assertStatus(200);
        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertEquals(
            'one_month',
            $response->json('data.0.survey_type')
        );
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function ItSearchOnlyThoseRecordsWithSpecificData(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $batch = CourseBatch::factory()->create();
        $enrollment = Enrollment::factory()->create();

        $nps_form = NPSForm::factory()
                    ->count(5)
                    ->create([
                        'course_id' => $course->id,
                        'student_id' => $student->id,
                        'batch_id' => $batch->id,
                        'enrollment_id' => $enrollment->id
                    ]);

        $response = $this->get(
            route('nps.search', [
                'search' => $student->full_name
            ])
        );
        $response->assertStatus(200);
        $response->assertOk();
        foreach ($response->json('data') as $data) {
            $this->assertEquals($student->id, $data['student']['id']);
            $this->assertEquals($course->id, $data['course']['id']);
            $this->assertEquals($batch->id, $data['batch']['id']);
            $this->assertEquals($enrollment->id, $data['enrollment']['id']);
        }
    }

    /**
     * @test
     */
    public function ItReturnsTheGraphDataAndUpperBlockData(): void
    {
        Sanctum::actingAs(User::factory()->create());
        NPSForm::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('nps.graph_index'));
        $response->assertStatus(200);
        $response->assertOk();
        $response->assertJsonCount(11, 'data.allData');
        $this->assertNotNull($response->json('data.countDetractor'));
        $this->assertNotNull($response->json('data.countPassive'));
        $this->assertNotNull($response->json('data.countPro'));
        $this->assertNotNull($response->json('data.nps'));
        $this->assertNotNull($response->json('data.responseCode'));
        $this->assertNotNull($response->json('data.totalEligible'));
        $this->assertNotNull($response->json('data.totalSubmitted'));
    }
}
