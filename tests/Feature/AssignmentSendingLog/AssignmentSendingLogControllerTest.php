<?php

namespace Tests\Feature\AssignmentSendingLog;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\AssignmentSendingLog\Entities\AssignmentLog;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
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

    /**
     * @test
     */
    public function itGivesBackSingleAssignmentLog(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $assignmentLog = AssignmentLog::factory()->create();
        $response = $this->get(route('assignment-log.show', $assignmentLog->id));

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->assertEquals('success', $response->json('status'));
    }

     /**
     * @test
     */
    public function itGivesBackSingleAssignmentLogStudentListing(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $assignmentLog = AssignmentLog::factory()->create();
        $assignmentLogMapping = AssignmentLogMapping::factory()->count(2)->create([
            'assignment_log_id' => $assignmentLog->id
        ]);
        $response = $this->get(route('assignment-log.get-student-list', $assignmentLog->id));
        $response
            ->assertOk()
            ->assertJsonCount(2, 'data');
        $this->assertEquals('success', $response->json('status'));
    }

    
}
