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
use Modules\NPS\Entities\NPSFormReason;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class NPSControllerTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * @test
     */
    public function itChecksNPSFormReasonFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $NPSFormReason = NPSFormReason::factory()->create();
        $response = $this->get(route('nps.reasons'));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function itChecksStudentQualificationTestIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        NPSFormReason::factory()->create();


        $response = $this->get(route('nps.survey-data', $enrollment->id));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function itChecksThatNpsStoreIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $batch = CourseBatch::factory()->create();
        $course = Course::factory()->create();
        $student = Student::factory()->create();

        $nps1 = NPSFormReason::factory()->create();
        $nps2 = NPSFormReason::factory()->create();
        

        $response = $this->post(route('nps.store'), [
            'rating' => '9',
            'answer' => 'lorem ipsum dolor',
            'enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'survey_type' => 'one_month',
            'reasons' => [$nps1->id,$nps2->id]
        ]);
        // dd($response->json());
        $response->assertStatus(201);

        $this->assertEquals(
            'NPS Submitted successfully',
            $response->json('message')
        );
        $this->assertEquals(
            $student->id,
            $response->json('data.student_id')
        );

        $this->assertEquals('success', $response->json('status'));
        
    }

    /**
     * @test
     */
    public function itChecksNpsFormFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        NPSForm::factory()->create();
        $response = $this->get(route('nps.index'));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function itChecksNpsFormFetchWithBatchFilterIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        NPSForm::factory(5)->create();

        $batch = CourseBatch::factory()->create();
        $batch1 = CourseBatch::factory()->create();
        NPSForm::factory()->create([
            'batch_id' => $batch->id
        ]);
        NPSForm::factory()->create([
            'batch_id' => $batch1->id
        ]);
        NPSForm::factory()->create([
            'batch_id' => $batch1->id
        ]);
        $response = $this->get(route('nps.index', [
            'course_batch_id[]' => [$batch->id, $batch1->id]
        ]));

        
        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.batch_id', $batch->id);

    }

    /**
     * @test
     */
    public function itChecksNpsFormFetchWithCourseFilterIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        NPSForm::factory(5)->create();

        $course = Course::factory()->create();
        $course1 = Course::factory()->create();
        NPSForm::factory()->create([
            'course_id' => $course->id
        ]);
        NPSForm::factory()->create([
            'course_id' => $course1->id
        ]);
        NPSForm::factory()->create([
            'course_id' => $course1->id
        ]);
        $response = $this->get(route('nps.index', [
            'course_id[]' => [$course->id, $course1->id]
        ]));

        
        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.course_id', $course->id);

    }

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
        $response->assertJsonCount(15, 'data');
        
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
