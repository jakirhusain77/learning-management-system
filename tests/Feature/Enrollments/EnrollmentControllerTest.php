<?php

namespace Tests\Feature\Enrollments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Tests\TestCase;

class EnrollmentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllEnrollmentsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory()
            ->count(20)
            ->create();
        $response = $this->get(route('enrollments.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertEquals(20, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(3)->create();

        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id
        ]);

        $response = $this->get(
            route('enrollments.index', ['course' => $course->course_name])
        );

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.course.id', $course->id)
            ->assertJsonPath('data.0.course.course_name', $course->course_name);
    }

    /**
     * @test
     */
    public function itFiltersByCourseBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(5)->create();

        $batch = CourseBatch::factory()->create();
        $enrollment = Enrollment::factory()
            ->count(10)
            ->create([
                'batch_id' => $batch->id
            ]);

        $response = $this->get(
            route('enrollments.index', ['course_batch' => $batch->batch_date])
        );

        $response
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.batch.id', $batch->id)
            ->assertJsonPath('data.0.batch.batch_date', $batch->batch_date);
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(10)->create();

        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4001',
            'course_id' => $course->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4002',
            'course_id' => $course->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4003',
            'course_id' => $course->id
        ]);

        $response = $this->get(
            route('enrollments.index', [
                'search' => 'EL-',
                'course' => $course->course_name
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.course.id', $course->id)
            ->assertJsonPath('data.0.course.course_name', $course->course_name);
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificCourseBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(10)->create();

        $batch = CourseBatch::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4001',
            'batch_id' => $batch->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4002',
            'batch_id' => $batch->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => 'EL-4003',
            'batch_id' => $batch->id
        ]);

        $response = $this->get(
            route('enrollments.index', [
                'search' => 'EL-',
                'course_batch' => $batch->batch_date
            ])
        );

        $response
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.batch.id', $batch->id)
            ->assertJsonPath('data.0.batch.batch_date', $batch->batch_date);
    }

    /**
     * @test
     */
    public function itCheckThatEnrollmentCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $package = Package::factory()->create();
        $courseBatch = CourseBatch::factory()->create();
        $response = $this->post(route('enrollments.store'), [
            'course_id' => $course->id,
            'status' => Enrollment::ACTIVE,
            'email' => 'uamir@admin.com',
            'phone' => '+12893712983',
            'password' => 'password',
            'name' => 'Umair Raza',
            'package_id' => $package->id,
            'batch_id' => $courseBatch->id
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals(
            'Enrollment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            $package->id,
            $response->json('data.enrollment.package.id')
        );
        $this->assertEquals(
            $course->id,
            $response->json('data.enrollment.course.id')
        );
        $this->assertEquals(
            $courseBatch->id,
            $response->json('data.enrollment.batch.id')
        );
    }

    /**
     * @test
     */
    public function itChecksThatEnrollmentCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $package = Package::factory()->create();
        $response = $this->put(route('enrollments.update', $enrollment->id), [
            'status' => Enrollment::ACTIVE,
            'package_id' => $package->id
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals(
            'Enrollment updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            $package->id,
            $response->json('data.enrollment.package.id')
        );
        $this->assertEquals(
            $enrollment->course_id,
            $response->json('data.enrollment.course.id')
        );
        $this->assertEquals(
            $enrollment->student_id,
            $response->json('data.enrollment.student.id')
        );
        $this->assertEquals(
            $enrollment->batch_id,
            $response->json('data.enrollment.batch.id')
        );
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheEnrollmentIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $package = Package::factory()->create();
        $response = $this->put(route('enrollments.update', 7612538), [
            'status' => Enrollment::ACTIVE,
            'package_id' => $package->id
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Enrollment Not Found', $response->json('message'));
    }
}
