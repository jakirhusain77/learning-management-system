<?php

namespace Tests\Feature\Evaluator;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Tests\TestCase;

class EvaluatorControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksEvaluatorListingData(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $Evaluator = User::factory()->create();
        $Result = Result::factory()->create();
        $response = $this->get(route('evaluator.index'));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function itCheckThatCourseDashboardListDataIsFine(): void
    {
        Sanctum::actingAs(User::factory()->create());

        User::factory()
            ->has(
                Result::factory(['status' => Result::EVALUATED])->count(5),
                'evaluator_results'
            )
            ->create(['full_name' => 'Test User 1']);
        User::factory()
            ->has(
                Result::factory([
                    'status' => Result::ACTIVE,
                    'evaluation_date' => today()
                        ->addDays(6)
                        ->format('Y-m-d')
                ])->count(4),
                'evaluator_results'
            )
            ->create(['full_name' => 'Test User 2']);

        $evaluatorMostResults = User::factory()
            ->has(
                Result::factory([
                    'status' => Result::ACTIVE,
                    'submitted_date' => today()
                        ->subDays(15)
                        ->format('Y-m-d'),
                    'evaluation_date' => today()
                        ->subDays(6)
                        ->format('Y-m-d')
                ])->count(3),
                'evaluator_results'
            )
            ->create(['full_name' => 'Test User 3']);

        $response = $this->get(
            route('evaluator.results.dashboard.list')
        )->assertOk();

        $this->assertCount(6, $response->json('data.evaluators'));
        $this->assertEquals(3, $response->json('data.pie.1.1'));
        $this->assertEquals(4, $response->json('data.pie.2.1'));
        $this->assertEquals(5, $response->json('data.pie.3.1'));
        $this->assertEquals(12, $response->json('data.pie.4.1'));
        $this->assertEquals(
            $evaluatorMostResults->id,
            $response->json('data.evaluators.0.id')
        );
        $this->assertEquals(3, $response->json('data.evaluators.0.Backlog'));
        $this->assertEquals(3, $response->json('data.evaluators.0.Total'));
    }
}
