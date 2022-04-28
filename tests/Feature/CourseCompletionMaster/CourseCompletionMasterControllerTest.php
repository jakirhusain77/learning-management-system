<?php

namespace Tests\Feature\CourseCompletionMaster;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Tests\TestCase;

class CourseCompletionMasterControllerTest extends TestCase
{
    use RefreshDatabase;
    /**
     * @test
     */
    public function itChecksCsatFormFetchWithCourseFilterIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $course = Course::factory()->create();
        Enrollment::factory()->count(5)->create();

        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id,
            'status' => 1 ,
            'current_percent' => 96.00,            
        ]);

        $response = $this->get(route('course-completion-master.index', [
            'course_id' => $course->id
        ]));

        // dd($response->json());

        
        $response
            ->assertOk();
        $response->assertJsonCount(1, 'data');


    }

}
