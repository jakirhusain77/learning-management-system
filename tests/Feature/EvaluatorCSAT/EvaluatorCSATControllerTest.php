<?php

namespace Tests\Feature\NPS;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Enrollment\Entities\Enrollment;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class EvaluatorCSATControllerTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * @test
     */
    public function itChecksEvaluatorCSATListingData(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $EvaluatorCSATForm = EvaluatorCSATForm::factory()->create();
        $response = $this->get(route('evaluator-csat.index'));

        $response->assertStatus(200);

    }

    /**
     * @test
     */
    public function itChecksCsatFormReasonFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        EvaluatorCSATFormReason::factory()->count(20)->create();
        $response = $this->get(route('evaluator-csat.questions'));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function ItListsAllEvaluatorCSATInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        EvaluatorCSATForm::factory()->create([
            'status' => 'A'
        ]);
        EvaluatorCSATForm::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('evaluator-csat.index'));
        $response->assertStatus(200);
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itChecksThatCsatStoreIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $result = Result::factory()->create();
        $student = Student::factory()->create();
        $evaluator = User::factory()->create();
        // $package = Package::factory()->create();

        $csat1 = EvaluatorCSATFormReason::factory()->create();
        $csat2 = EvaluatorCSATFormReason::factory()->create();
        

        $response = $this->post(route('evaluator-csat.store'), [
            'rating' => '9',
            'details' => 'lorem ipsum dolor',
            'result_id' => $result->id,
            'evaluator_id' => $evaluator->id,
            'student_id' => $student->id,
            'reason' => [$csat1->id,$csat2->id]
        ]);
        $response->assertStatus(201);

        $this->assertEquals(
            'Evaluator CSAT Submitted Successfully',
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
    public function ItReturnsTheGraphDataAndUpperBlockData(): void
    {
        Sanctum::actingAs(User::factory()->create());
        EvaluatorCSATForm::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('evaluator-csat.graph_index'));
        $response->assertStatus(200);
        $response->assertOk();
        $response->assertJsonCount(11, 'data.allData');
        $this->assertNotNull($response->json('data.countDetractor'));
        $this->assertNotNull($response->json('data.countPassive'));
        $this->assertNotNull($response->json('data.countPro'));
        $this->assertNotNull($response->json('data.csat'));
        $this->assertNotNull($response->json('data.responseCode'));
        $this->assertNotNull($response->json('data.totalEligible'));
        $this->assertNotNull($response->json('data.totalSubmitted'));
    }

     /**
     * @test
     */
    public function itChecksThatCsatElligibilityCheckIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $result = Result::factory()->create();
        $student = Student::factory()->create();
        $evaluator = User::factory()->create();
        // $package = Package::factory()->create();

        $csat1 = EvaluatorCSATFormReason::factory()->create();
        $csat2 = EvaluatorCSATFormReason::factory()->create();
        

        $this->post(route('evaluator-csat.store'), [
            'rating' => '9',
            'details' => 'lorem ipsum dolor',
            'result_id' => $result->id,
            'evaluator_id' => $evaluator->id,
            'student_id' => $student->id,
            'reason' => [$csat1->id,$csat2->id]
        ]);

        $response = $this->post(route('evaluator-csat.check-available'),[
            'result_id' => $result->id,
            'student_id' => $student->id,
        ]);

        $response->assertStatus(200);

        $this->assertEquals(
            'Already Submitted',
            $response->json('message')
        );
        
    }
}
