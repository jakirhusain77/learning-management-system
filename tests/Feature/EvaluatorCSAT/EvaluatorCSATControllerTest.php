<?php

namespace Tests\Feature\NPS;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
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
}
