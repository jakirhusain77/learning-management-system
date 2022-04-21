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
    public function itChecksNPSFormReasonFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $NPSFormReason = EvaluatorCSATForm::factory()->create();
        $response = $this->get(route('nps.reasons'));

        $response->assertStatus(200);
    }
}
