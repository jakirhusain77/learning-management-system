<?php

namespace Tests\Feature\Enrollments;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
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
            ->count(5)
            ->create();
        $response = $this->get(route('enrollments.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertEquals(5, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itChecksThatListsAllEnrollmentsInPaginateWayOnlyContainsActiveEnrollments(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory()
            ->count(3)
            ->create();
        Enrollment::factory()
            ->count(2)
            ->create(['status' => Enrollment::PENDING]);
        $response = $this->get(route('enrollments.index'));
        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertEquals(3, $response->json('meta.total'));
        $this->assertEquals(
            Enrollment::ACTIVE,
            $response->json('data.0.status')
        );
        $this->assertEquals(
            Enrollment::ACTIVE,
            $response->json('data.1.status')
        );
        $this->assertEquals(
            Enrollment::ACTIVE,
            $response->json('data.2.status')
        );
    }

    /**
     * @test
     */
    public function itGivesBackSingleEnrollment(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $enrollment = Enrollment::factory()->create();

        $response = $this->get(route('enrollments.show', $enrollment->id));

        $response->assertOk();
        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(3)->create();

        $course = Course::factory()->create();
        $course1 = Course::factory()->create();
        Enrollment::factory()->create([
            'course_id' => $course->id
        ]);
        Enrollment::factory()->create([
            'course_id' => $course1->id
        ]);
        Enrollment::factory()->create([
            'course_id' => $course->id
        ]);

        $response = $this->get(
            route('enrollments.index', [
                'course_id[]' => [$course->id, $course1->id]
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
    public function itFiltersByPackage(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(3)->create();

        $package = Package::factory()->create();
        $package1 = Package::factory()->create();
        Enrollment::factory()->create([
            'package_id' => $package->id
        ]);
        Enrollment::factory()->create([
            'package_id' => $package1->id
        ]);
        Enrollment::factory()->create([
            'package_id' => $package1->id
        ]);

        $response = $this->get(
            route('enrollments.index', [
                'package_id[]' => [$package->id, $package1->id]
            ])
        );

        $response->assertOk()->assertJsonCount(3, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByCourseBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(5)->create();

        $batch = CourseBatch::factory()->create();
        $batch1 = CourseBatch::factory()->create();
        Enrollment::factory()->create([
            'batch_id' => $batch->id
        ]);
        Enrollment::factory()->create([
            'batch_id' => $batch1->id
        ]);
        Enrollment::factory()->create([
            'batch_id' => $batch1->id
        ]);

        $response = $this->get(
            route('enrollments.index', [
                'course_batch_id[]' => [$batch->id, $batch1->id]
            ])
        );

        $response->assertOk()->assertJsonCount(3, 'data');
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()
            ->count(5)
            ->create([
                'course_id' => $course->id
            ]);
        Enrollment::factory(10)->create();

        $response = $this->get(
            route('enrollments.index', [
                'search' => 'LS',
                'course_id[]' => $course->id
            ])
        );

        $response->assertOk();
        foreach ($response->json('data') as $data) {
            $this->assertEquals($course->id, $data['course']['id']);
        }
    }

    /**
     * @test
     */
    public function itSearchOnlyThoseRecordsWithSpecificCourseBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory(10)->create();

        $batch = CourseBatch::factory()->create();
        Enrollment::factory()
            ->count(5)
            ->create([
                'batch_id' => $batch->id
            ]);

        $response = $this->get(
            route('enrollments.index', [
                'search' => 'LS',
                'course_batch_id[]' => $batch->id
            ])
        );

        $response->assertOk();
        foreach ($response->json('data') as $data) {
            $this->assertEquals($batch->id, $data['batch']['id']);
        }
    }

    /**
     * @test
     */
    public function itCheckThatCourseEnrollmentCanBeStoredWithoutBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $package = Package::factory()->create();
        Mail::fake();
        $response = $this->post(route('enrollments.store'), [
            'course_id' => $course->id,
            'status' => Enrollment::ACTIVE,
            'email' => 'uamir@admin.com',
            'phone' => '+12893712983',
            'name' => 'Umair Raza',
            'reference_package' => $package->id,
            'bootcamp_name' => 'Test boot camp'
        ]);
        $response->assertStatus(201);
        Mail::assertQueued(StudentPasswordGeneration::class);

        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals(
            'Enrollment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            $course->id,
            $response->json('data.enrollment.course.id')
        );
        $this->assertEquals(
            $package->name,
            $response->json('data.enrollment.reference_package.name')
        );
        $this->assertEquals(
            'Test boot camp',
            $response->json('data.enrollment.bootcamp_name')
        );
    }

    /**
     * @test
     */
    public function itCheckThatCourseEnrollmentCanBeStoredWithBatch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $package = Package::factory()->create();
        $batch = CourseBatch::factory()->create();
        Mail::fake();
        $response = $this->post(route('enrollments.store'), [
            'course_id' => $course->id,
            'status' => Enrollment::ACTIVE,
            'email' => 'uamir@admin.com',
            'phone' => '+12893712983',
            'name' => 'Umair Raza',
            'reference_package' => $package->id,
            'bootcamp_name' => 'Test boot camp',
            'batch_id' => $batch->id
        ]);
        $response->assertStatus(201);
        Mail::assertQueued(StudentPasswordGeneration::class);
        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals(
            'Enrollment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            $course->id,
            $response->json('data.enrollment.course.id')
        );
        $this->assertEquals(
            $batch->id,
            $response->json('data.enrollment.batch.id')
        );
        $this->assertNotNull(
            $response->json('data.enrollment.enrollment_code')
        );
        $this->assertEquals(
            $package->name,
            $response->json('data.enrollment.reference_package.name')
        );
        $this->assertEquals(
            'Test boot camp',
            $response->json('data.enrollment.bootcamp_name')
        );
    }

    /**
     * @test
     */
    public function itCheckThatCourseEnrollmentCanBeStoredWithTagsForStudent(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $course = Course::factory()->create();
        $package = Package::factory()->create();
        $batch = CourseBatch::factory()->create();
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        Mail::fake();
        $response = $this->post(route('enrollments.store'), [
            'course_id' => $course->id,
            'status' => Enrollment::ACTIVE,
            'email' => 'uamir@admin.com',
            'phone' => '+12893712983',
            'name' => 'Umair Raza',
            'reference_package' => $package->id,
            'bootcamp_name' => 'Test boot camp',
            'batch_id' => $batch->id,
            'tags' => [
                ['key' => $tag1->id, 'value' => $tag1->name],
                ['key' => $tag2->id, 'value' => $tag2->name],
                ['key' => 0, 'value' => 'test 12']
            ]
        ]);
        $student = Student::query()->first();
        Mail::assertQueued(StudentPasswordGeneration::class);
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals(
            'Enrollment created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals(
            $course->id,
            $response->json('data.enrollment.course.id')
        );
        $this->assertEquals(
            $batch->id,
            $response->json('data.enrollment.batch.id')
        );
        $this->assertNotNull(
            $response->json('data.enrollment.enrollment_code')
        );
        $this->assertEquals(
            $package->name,
            $response->json('data.enrollment.reference_package.name')
        );
        $this->assertEquals(
            'Test boot camp',
            $response->json('data.enrollment.bootcamp_name')
        );
        $this->assertCount(3, $student->tags);
    }

    /**
     * @test
     */
    public function itCheckThatBatchCanBeAddedToEnrollment(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment1 = Enrollment::factory()->create([
            'enrollment_code' => null,
            'batch_id' => null
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'enrollment_code' => null,
            'batch_id' => null
        ]);
        $enrollment3 = Enrollment::factory()->create([
            'enrollment_code' => null,
            'batch_id' => null
        ]);
        $this->assertNull($enrollment1->enrollment_code);
        $this->assertNull($enrollment1->batch_id);

        $batch = CourseBatch::factory()->create();
        $response = $this->post(route('enrollments.add.batch'), [
            'enrollment_ids' => [
                $enrollment1->id,
                $enrollment2->id,
                $enrollment3->id
            ],
            'batch_id' => $batch->id
        ]);

        $response->assertOk();
        $this->assertNotNull($enrollment1->fresh()->enrollment_code);
        $this->assertNotNull($enrollment1->fresh()->batch_id);
        $this->assertNotNull($enrollment2->fresh()->enrollment_code);
        $this->assertNotNull($enrollment2->fresh()->batch_id);
        $this->assertNotNull($enrollment3->fresh()->enrollment_code);
        $this->assertNotNull($enrollment3->fresh()->batch_id);
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatEnrollmentCanBeCertified(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment1 = Enrollment::factory()->create([
            'is_certified' => 0
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'is_certified' => 0
        ]);
        $enrollment3 = Enrollment::factory()->create([
            'is_certified' => 0
        ]);
        $response = $this->post(route('enrollments.certify'), [
            'enrollment_ids' => [
                $enrollment1->id,
                $enrollment2->id,
                $enrollment3->id
            ]
        ]);

        $response->assertOk();
        $this->assertEquals(1, $enrollment1->fresh()->is_certified);
        $this->assertEquals(now(), $enrollment1->fresh()->certified_datetime);
        $this->assertEquals(1, $enrollment2->fresh()->is_certified);
        $this->assertEquals(now(), $enrollment2->fresh()->certified_datetime);
        $this->assertEquals(1, $enrollment3->fresh()->is_certified);
        $this->assertEquals(now(), $enrollment3->fresh()->certified_datetime);
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itCheckThatPackageEnrollmentCanBeStored(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $package = Package::factory()
            ->hasCourses(10)
            ->create();
        $response = $this->post(route('enrollments.package.store'), [
            'package_id' => $package->id,
            'student_id' => $student->id
        ]);

        $response->assertStatus(201);
        $this->assertEquals(
            'Enrollments created successfully',
            $response->json('message')
        );
        $this->assertDatabaseCount('enrollments', 10);
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatEnrollmentCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $response = $this->put(route('enrollments.update', $enrollment->id), [
            'status' => Enrollment::ACTIVE
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.enrollment'));
        $this->assertEquals(
            'Enrollment updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));

        $this->assertEquals(
            $enrollment->course_id,
            $response->json('data.enrollment.course.id')
        );
        $this->assertEquals(
            $enrollment->student_id,
            $response->json('data.enrollment.student.id')
        );
        $this->assertEquals(
            $enrollment->bootcamp_name,
            $response->json('data.enrollment.bootcamp_name')
        );
    }

    /**
     * @test
     */
    public function itChecksThatEnrollmentMcqScoreCanBeUpdated(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $response = $this->put(
            route('enrollments.update.mcq', $enrollment->id),
            [
                'mcq_score' => 89,
                'mcq_completed' => Enrollment::MCQ_NOT_COMPLETED
            ]
        );
        $response->assertOk();
        $this->assertEquals(
            'Enrollment mcq score updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));

        $this->assertEquals(
            Enrollment::MCQ_NOT_COMPLETED,
            $enrollment->fresh()->mcq_completed
        );
        $this->assertEquals(89, $enrollment->fresh()->mcq_score);
    }

    /**
     * @test
     */
    public function itChecksThatEnrollmentCertifiedStatusCanBeUpdated(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $enrollment = Enrollment::factory()->create([
            'status' => Enrollment::NOT_CERTIFIED
        ]);
        $response = $this->put(route('enrollments.status.update'), [
            'enrollment_id' => $enrollment->id,
            'status' => Enrollment::CERTIFIED
        ]);
        $response->assertOk();
        $this->assertEquals(
            'Enrollment status updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));

        $this->assertEquals(
            Enrollment::CERTIFIED,
            $enrollment->fresh()->is_certified
        );
        $this->assertEquals($user->id, $enrollment->fresh()->certified_by);
        $this->assertEquals(now(), $enrollment->fresh()->certified_datetime);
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
        $this->assertEquals('Resource Not Found', $response->json('message'));
    }

    /**
     * @test
     */
    public function itCheckThatTotalExerciseAreInTheListingResponse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()
            ->hasEnrollments(5)
            ->hasAssignments(5)
            ->create();
        $response = $this->get(route('enrollments.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertNotNull($response->json('data.0.total_exercises'));
        $this->assertEquals(5, $response->json('data.0.total_exercises'));
    }

    /**
     * @test
     */
    public function itCheckThatWrittenExerciseAreInTheListingResponse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()
            ->hasEnrollments(5)
            ->hasAssignments(5, ['assignment_type' => Assignment::TYPE_WRITTEN])
            ->create();
        $response = $this->get(route('enrollments.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertNotNull($response->json('data.0.witten_exercises'));
        $this->assertEquals(5, $response->json('data.0.witten_exercises'));
    }

    /**
     * @test
     */
    public function itCheckThatSubjectiveExerciseAreInTheListingResponse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()
            ->hasEnrollments(5)
            ->hasAssignments(5, [
                'assignment_type' => Assignment::TYPE_SUBJECTIVE
            ])
            ->create();
        $response = $this->get(route('enrollments.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertNotNull($response->json('data.0.subjective_exercises'));
        $this->assertEquals(5, $response->json('data.0.subjective_exercises'));
    }

    /**
     * @test
     */
    public function itCheckThatEnrollmentDashboardListDataIsFine(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Enrollment::factory()
            ->for(Student::factory(['created_at' => now()->subDays(30)]))
            ->count(5)
            ->create(['created_at' => now()->subDays(30)]);
        Enrollment::factory()
            ->for(Student::factory(['created_at' => now()->subDays(90)]))
            ->count(5)
            ->create(['created_at' => now()->subDays(90)]);
        Enrollment::factory()
            ->for(Student::factory(['created_at' => now()->subDays(5)]))
            ->count(5)
            ->create(['created_at' => now()->subDays(5)]);
        $response = $this->get(route('enrollments.dashboard.list'));
        $response->assertOk();
        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(5, $response->json('data.bar.1.1'));
        $this->assertEquals(10, $response->json('data.bar.2.1'));
        $this->assertEquals(15, $response->json('data.bar.3.1'));
    }
}
