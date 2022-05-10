<?php

namespace Tests\Feature\Enrollments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Tests\TestCase;

class EnrollmentCSVReportControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllEnrollmentCSVReportInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        EnrollmentCSVReport::factory()
            ->count(3)
            ->create();
        $response = $this->get(route('enrollment-csv-report'));
        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertEquals(3, $response->json('meta.total'));
    }

    

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithUserName(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $user = User::factory()->create();
        $enrollment_csv_report = EnrollmentCSVReport::factory()
            ->count(5)
            ->create([
                'user_id' => $user->id
            ]);
        EnrollmentCSVReport::factory(10)->create();

        $response = $this->get(
            route('enrollment-csv-report', [
                'search' => $user->full_name,
            ])
        );

        $response->assertOk();
        foreach ($response->json('data') as $data) {
            $this->assertEquals($user->full_name, $data['user']['full_name']);
        }
    }

}
