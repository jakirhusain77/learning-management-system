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
use Tests\TestCase;

class BootcampCourseControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itChecksThatBootcampCourseCanBeStored(): void
    {
        $user = User::factory()->create();
        $courseCategory = CourseCategory::factory()->create();
        $courseBatch = CourseBatch::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->post(route('bootcamp-course.store'), [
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
            'Bootcamp Course created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            Course::BOOTCAMP_COURSE,
            $response->json('data.course.course_type')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatBootcampCourseCanBeUpdated(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $courseCategory = CourseCategory::factory()->create();
        $user1 = User::factory()->create();
        $courseCategory1 = CourseCategory::factory()->create();

        $course = Course::factory()->create([
            'status' => 0,
            'course_name' => 'Umaor',
            'duration_days' => 21,
            'course_category_id' => $courseCategory->id,
            'default_evaluator_id' => $user->id,
            'default_written_evaluator_id' => $user->id,
            'student_coach_id' => $user->id,
            'course_type' => Course::BOOTCAMP_COURSE,
            'student_writing_coach_id' => $user->id,
            'freelance_id' => $user->id,
            'placement_id' => $user->id,
            'created_by' => $user->id,
            'updated_by' => $user->id
        ]);

        $response = $this->put(route('bootcamp-course.update', $course->id), [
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
            Course::BOOTCAMP_COURSE,
            $response->json('data.course.course_type')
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
            'Bootcamp Course updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheBootcampCourseIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $response = $this->put(route('bootcamp-course.update', 1268376), [
            'course_id' => $course->id
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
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

        $response = $this->put(route('bootcamp-course.update', $course->id), [
            'course_id' => $course->id,
            'remove_mentors' => 1
        ]);
        $response->assertOk()->assertJsonCount(0, 'data.course.mentors');
        $this->assertEquals(
            'Bootcamp Course updated successfully',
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

        $response = $this->put(route('bootcamp-course.update', $course->id), [
            'course_id' => $course->id,
            'remove_evaluators' => 1
        ]);
        $response->assertOk()->assertJsonCount(0, 'data.course.evaluators');
        $this->assertEquals(
            'Bootcamp Course updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }
}
