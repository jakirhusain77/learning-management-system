<?php

namespace Tests\Feature\ProjectManagement;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\ProjectManagement\Entities\Project;
use Tests\TestCase;

class ProjectControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllProjectInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('projects.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::factory(3)->create();

        $course = Course::factory()->create();

        Project::factory()
            ->count(2)
            ->create([
                'course_id' => $course->id
            ]);

        $response = $this->get(
            route('projects.index', [
                'course_ids' => [$course->id]
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.course.id', $course->id)
            ->assertJsonPath('data.0.course.course_name', $course->course_name);
    }

    /**
     * @test
     */
    public function itFiltersByBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Project::factory(3)->create();

        $batch = CourseBatch::factory()->create();

        Project::factory()
            ->count(2)
            ->create([
                'batch_id' => $batch->id
            ]);

        $response = $this->get(
            route('projects.index', [
                'batch_ids' => [$batch->id]
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.batch.id', $batch->id)
            ->assertJsonPath('data.0.batch.batch_date', $batch->batch_date);
    }
}
