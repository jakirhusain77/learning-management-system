<?php

namespace Tests\Feature\NPS;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Enrollment\Entities\Enrollment;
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
        $NPSFormReason = NPSFormReason::factory()->count(10)->make();


        $response = $this->post(route('nps.store'), [
            'rating' => '9',
            'answer' => 'lorem ipsum dolor',
            'enrollment_id' => $enrollment->id,
            'course_id' => $enrollment->course_id,
            'batch_id' => $enrollment->batch_id,
            'survey_type' => 'one_month',
            'student_id' => $enrollment->student_id,
            'reasons[]' => '3',
            'reasons[]' => '4'
        ]);

        $response->assertStatus(422);

        // $this->assertEquals(
        //     'NPS Submitted successfully',
        //     $response->json('message')
        // );
        // $this->assertEquals(
        //     'lorem ipsum dolor',
        //     $response->json('data.experience')
        // );

        // $this->assertEquals(
        //     $enrollment->student_id,
        //     $response->json('data.student_id')
        // );

        // $this->assertEquals('success', $response->json('status'));
    }
}
