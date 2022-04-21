<?php

namespace Tests\Feature\NPS;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class ClassCSATControllerTest extends TestCase
{
    use RefreshDatabase;
    
    /**
     * @test
     */
    public function itChecksClassCSATReasonFetchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $ClassCSATFormReason = ClassCSATFormReason::factory()->create();
        $response = $this->get(route('class-csat.index'));

        $response->assertStatus(200);
    }

    /**
     * @test
     */
    public function ItReturnsTheQuestionsData(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ClassCSATFormReason::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('class-csat.questions'));
        $response->assertStatus(200);
        $response->assertOk();
        // $response->assertJsonCount(11, 'data.allData');
        // $this->assertNotNull($response->json('data.countDetractor'));
        // $this->assertNotNull($response->json('data.countPassive'));
        // $this->assertNotNull($response->json('data.countPro'));
        // $this->assertNotNull($response->json('data.nps'));
        // $this->assertNotNull($response->json('data.responseCode'));
        // $this->assertNotNull($response->json('data.totalEligible'));
        // $this->assertNotNull($response->json('data.totalSubmitted'));
    }

    /**
     * @test
     */
    public function ItReturnsTheGraphDataAndUpperBlockData(): void
    {
        Sanctum::actingAs(User::factory()->create());
        ClassCSATForm::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('class-csat.graph_index'));
        $response->assertStatus(200);
        $response->assertOk();
        // $response->assertJsonCount(11, 'data.allData');
        // $this->assertNotNull($response->json('data.countDetractor'));
        // $this->assertNotNull($response->json('data.countPassive'));
        // $this->assertNotNull($response->json('data.countPro'));
        // $this->assertNotNull($response->json('data.nps'));
        // $this->assertNotNull($response->json('data.responseCode'));
        // $this->assertNotNull($response->json('data.totalEligible'));
        // $this->assertNotNull($response->json('data.totalSubmitted'));
    }
}
