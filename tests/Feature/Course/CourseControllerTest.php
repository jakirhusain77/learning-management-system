<?php

namespace Tests\Feature\Course;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Tests\TestCase;

class CourseControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCoursesInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()
            ->count(15)
            ->create();
        $response = $this->get(route('course.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itListsAllCourseMentors(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()
            ->hasMentors(5)
            ->create();
        $response = $this->get(route('course.mentors.index', $course->id));
        $response->assertOk();
        $response->assertJsonCount(5, 'data.mentors');
    }

    /**
     * @test
     */
    public function itListsAllCoursesForAssignmentInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()
            ->count(3)
            ->create();
        $response = $this->get(route('course.index-for-assignment-library'));
        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertNotNull($response->json('data.0.id'));
        $this->assertNotNull($response->json('data.0.course_name'));
        $this->assertNotNull($response->json('data.0.duration_days'));
        $this->assertNotNull($response->json('data.0.assignments_count'));
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itListsAllCoursesForAssignmentInPaginateWayWithSearch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()
            ->count(3)
            ->create();
        Course::factory()->create(['course_name' => 'test']);
        Course::factory()->create(['course_name' => 'test12']);
        Course::factory()->create(['course_name' => 'test123']);
        $response = $this->get(
            route('course.index-for-assignment-library', ['search' => 'test'])
        );
        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertNotNull($response->json('data.0.id'));
        $this->assertNotNull($response->json('data.0.course_name'));
        $this->assertNotNull($response->json('data.0.duration_days'));
        $this->assertNotNull($response->json('data.0.assignments_count'));
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itSearchListOfCourses(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Course::factory()->create(['course_name' => 'Umair']);
        Course::factory()->create(['course_name' => 'Yasir']);
        Course::factory()->create(['course_name' => 'Umair1']);
        Course::factory()->create(['course_name' => 'Masir']);
        $response = $this->get(route('course.index', ['search' => 'Umair']));
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itListsAllCourseFaqsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()
            ->hasFaqs(15)
            ->create();
        $response = $this->get(route('course.faqs', $course->id));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseCanBeStored(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        $courseBatch = CourseBatch::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('course.store'), [
            'status' => 0,
            'course_name' => 'Umaor',
            'duration_days' => 21,
            'course_category_id' => $courseCategory->id,
            'default_evaluator_id' => $user->id,
            'default_written_evaluator_id' => $user->id,
            'student_coach_id' => $user->id,
            'student_writing_coach_id' => $user->id,
            'course_batch_id' => $courseBatch->id
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course'));
        $this->assertEquals(
            'Course created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        $user1 = User::factory()->create();
        $courseCategory1 = CourseCategory::factory()->create();
        Sanctum::actingAs($user);

        $course = Course::factory()->create([
            'status' => 0,
            'course_name' => 'Umaor',
            'duration_days' => 21,
            'course_category_id' => $courseCategory->id,
            'default_evaluator_id' => $user->id,
            'default_written_evaluator_id' => $user->id,
            'student_coach_id' => $user->id,
            'student_writing_coach_id' => $user->id,
            'freelance_id' => $user->id,
            'placement_id' => $user->id,
            'created_by' => $user->id,
            'updated_by' => $user->id
        ]);

        $response = $this->put(route('course.update', $course->id), [
            'status' => 0,
            'course_id' => $course->id,
            'course_name' => 'Yasir',
            'duration_days' => 25,
            'course_category_id' => $courseCategory1->id,
            'default_evaluator_id' => $user1->id,
            'default_written_evaluator_id' => $user1->id,
            'student_coach_id' => $user1->id,
            'student_writing_coach_id' => $user1->id
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.course'));
        $this->assertEquals(
            'Yasir',
            $response->json('data.course.course_name')
        );
        $this->assertEquals(
            $user1->id,
            $response->json('data.course.default_evaluator.id')
        );
        $this->assertEquals(
            $user1->id,
            $response->json('data.course.default_written_evaluator.id')
        );
        $this->assertEquals(
            $user1->id,
            $response->json('data.course.student_coach.id')
        );
        $this->assertEquals(
            $user1->id,
            $response->json('data.course.student_writing_coach.id')
        );
        $this->assertEquals(0, $response->json('data.course.status'));
        $this->assertEquals(
            'Course updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseMentorMappingsCanBeRemoved(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $course = Course::factory()->create();
        CourseMentorMapping::factory()->create([
            'course_id' => $course->id
        ]);
        CourseMentorMapping::factory()->create([
            'course_id' => $course->id
        ]);
        CourseMentorMapping::factory()->create([
            'course_id' => $course->id
        ]);

        $this->assertCount(3, $course->mentors);

        $response = $this->put(route('course.update', $course->id), [
            'course_id' => $course->id,
            'remove_mentors' => 1
        ]);
        $response->assertOk()->assertJsonCount(0, 'data.course.mentors');
        $this->assertEquals(
            'Course updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseEvaluatorMappingsCanBeRemoved(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $course = Course::factory()->create();
        CourseEvaluatorMapping::factory()->create([
            'course_id' => $course->id
        ]);
        CourseEvaluatorMapping::factory()->create([
            'course_id' => $course->id
        ]);
        CourseEvaluatorMapping::factory()->create([
            'course_id' => $course->id
        ]);

        $this->assertCount(3, $course->evaluators);

        $response = $this->put(route('course.update', $course->id), [
            'course_id' => $course->id,
            'remove_evaluators' => 1
        ]);
        $response->assertOk()->assertJsonCount(0, 'data.course.evaluators');
        $this->assertEquals(
            'Course updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $response = $this->put(route('course.update', 1268376), [
            'course_id' => $course->id
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
    }

    /**
     * @test
     */
    public function itCheckThatOldCourseIdIsUpdatedWithNew(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $enrollment = Enrollment::factory()->create([
            'course_id' => $course->id
        ]);
        $enrollment1 = Enrollment::factory()->create([
            'course_id' => $course->id
        ]);
        $enrollment2 = Enrollment::factory()->create([
            'course_id' => $course->id
        ]);
        $newCourse = Course::factory()->create();

        $response = $this->post(route('course.transfer-to-other'), [
            'current_id' => $course->id,
            'new_id' => $newCourse->id
        ]);

        $response->assertOk();

        $this->assertEquals($newCourse->id, $enrollment->fresh()->course_id);
        $this->assertEquals($newCourse->id, $enrollment1->fresh()->course_id);
        $this->assertEquals($newCourse->id, $enrollment2->fresh()->course_id);
        $this->assertEquals(
            'Enrollments updated with new course id',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itCheckThatCourseDashboardListDataIsFine(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $courseMostAssignments = Course::factory()
            ->has(
                Enrollment::factory()->has(
                    StudentAssignment::factory([
                        'status' => StudentAssignment::STATUS_SUBMITTED
                    ])->count(3),
                    'studentAssignments'
                )
            )
            ->create(['course_name' => 'Test Course 1']);
        Course::factory()
            ->has(
                Enrollment::factory()->has(
                    StudentAssignment::factory([
                        'status' => StudentAssignment::STATUS_ACTIVE
                    ])->count(2),
                    'studentAssignments'
                )
            )
            ->create(['course_name' => 'Test Course 2']);

        Course::factory()
            ->has(
                Enrollment::factory()->has(
                    StudentAssignment::factory([
                        'status' => StudentAssignment::STATUS_EVALUATED
                    ]),
                    'studentAssignments'
                )
            )
            ->create(['course_name' => 'Test Course 3']);

        $response = $this->get(
            route('course.student-assignments.dashboard.list')
        )->assertOk();

        $this->assertCount(6, $response->json('data.courses'));
        $this->assertEquals(2, $response->json('data.pie.1.1'));
        $this->assertEquals(3, $response->json('data.pie.2.1'));
        $this->assertEquals(6, $response->json('data.pie.3.1'));
        $this->assertEquals(
            $courseMostAssignments->id,
            $response->json('data.courses.0.id')
        );
        $this->assertEquals(3, $response->json('data.courses.0.Submitted'));
        $this->assertEquals(3, $response->json('data.courses.0.Total'));
    }
}
