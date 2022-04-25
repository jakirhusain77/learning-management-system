<?php

namespace Tests\Feature\AssignmentSendingLog;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Tests\TestCase;

class AssignmentSendingLogControllerTest extends TestCase
{
    use RefreshDatabase;
    
     /**
     * @test
     */
    public function ItListsAllAssignmentLogInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        AssignmentLog::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('assignment-log.index'));
        $response->assertStatus(200);
        $response->assertOk();
        
    }


    /**
     * @test
     */
    public function itChecksAssignmentLogListWithSearchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());

        AssignmentLog::factory(5)->create();

       AssignmentLog::factory()->create([
            'process_id' => 987547
        ]);
        $data = AssignmentLog::factory()->create([
            'process_id' => 987547
        ]);
        $response = $this->get(route('assignment-log.index', ['search' => '987547']));

        $response->assertJsonCount(2, 'data');        
        $response
            ->assertOk();

    }

    
}
