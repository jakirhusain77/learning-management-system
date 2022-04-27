<?php

namespace Tests\Feature\Evaluator;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Result\Entities\Result;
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
}
