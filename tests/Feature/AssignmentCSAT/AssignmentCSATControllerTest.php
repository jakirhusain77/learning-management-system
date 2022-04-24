<?php

namespace Tests\Feature\AssignmentCSAT;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Route;
use Tests\TestCase;

class AssignmentCSATControllerTest extends TestCase
{
   
    use RefreshDatabase;
    /**
     * @test
     */
    public function itChecksCsatFormFetchWithCourseFilterIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        AssignmentCSATForm::factory(5)->create();

        $course = Course::factory()->create();
        $course1 = Course::factory()->create();
        AssignmentCSATForm::factory()->create([
            'course_id' => $course->id
        ]);
        AssignmentCSATForm::factory()->create([
            'course_id' => $course1->id
        ]);
        AssignmentCSATForm::factory()->create([
            'course_id' => $course1->id
        ]);
        $response = $this->get(route('assignment-csat.index', [
            'course_id[]' => [$course->id, $course1->id]
        ]));

        // dd($response->json());

        
        $response
            ->assertOk();

    }

     /**
     * @test
     */
    public function ItListsAllCSATInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        AssignmentCSATForm::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('assignment-csat.index'));
        $response->assertStatus(200);
        $response->assertOk();
        
    }

     /**
     * @test
     */
    public function itChecksCsatFormReasonFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $NPSFormReason = AssignmentCSATFormReasons::factory()->create();
        $response = $this->get(route('nps.reasons'));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function itChecksThatCsatStoreIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $batch = CourseBatch::factory()->create();
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $assignment = Assignment::factory()->create();
        // $package = Package::factory()->create();

        $csat1 = AssignmentCSATFormReasons::factory()->create();
        $csat2 = AssignmentCSATFormReasons::factory()->create();
        

        $response = $this->post(route('assignment-csat.store'), [
            'rating' => '9',
            'comment' => 'lorem ipsum dolor',
            'enrollment_id' => $enrollment->id,
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'selectedOrderIds' => [$csat1->id,$csat2->id]
        ]);
        $response->assertStatus(201);

        $this->assertEquals(
            'Assignment CSAT Submitted Successfully',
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
    public function itChecksCsatFormReasonGraphDataFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        AssignmentCSATForm::factory()
        ->count(15)
        ->create();
        $response = $this->get(route('assignment-csat.graph_index'));
        $response->assertStatus(200);
        $response->assertOk();
        $this->assertNotNull($response->json('data.totalEligible'));
        $this->assertNotNull($response->json('data.totalSubmitted'));
        $this->assertNotNull($response->json('data.countPro'));
        $this->assertNotNull($response->json('data.csat'));
    }

    /**
     * @test
     */
    public function itChecksThatCsatEligibilityCheckIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $batch = CourseBatch::factory()->create();
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $assignment = Assignment::factory()->create();
        // $package = Package::factory()->create();

        $csat1 = AssignmentCSATFormReasons::factory()->create();
        $csat2 = AssignmentCSATFormReasons::factory()->create();
        

       $this->post(route('assignment-csat.store'), [
            'rating' => '9',
            'comment' => 'lorem ipsum dolor',
            'enrollment_id' => $enrollment->id,
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'batch_id' => $batch->id,
            'selectedOrderIds' => [$csat1->id,$csat2->id]
        ]);

        $response = $this->post(route('assignment-csat.check-available'),[
            'enrollment_id' => $enrollment->id,
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ]);

        $response->assertStatus(200);

        $this->assertEquals(
            'Already Submitted',
            $response->json('message')
        );
        
    }

}
