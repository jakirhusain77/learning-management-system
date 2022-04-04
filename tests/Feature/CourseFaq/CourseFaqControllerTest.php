<?php

namespace Tests\Feature\CourseFaq;

use App\Models\User;
use Database\Seeders\CourseFaqSeeder;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseFaq\Entities\CourseFaq;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CourseFaqControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCourseFaqsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seed(CourseFaqSeeder::class);
        $response = $this->get(route('course-faqs.index'));
        $response->assertOk();
        $response->assertJsonCount(15, 'data');
        $this->assertEquals(20, $response->json('meta.total'));
        $this->assertDatabaseCount('course_faqs', 20);
    }

    /**
     * @test
     */
    public function itCheckThatCourseFaqCanBeStored()
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();

        $response = $this->post(route('course-faqs.store'), [
            'course_id' => $course->id,
            'question' => 'Question was created for this course',
            'answer' => 'Answer was created for this course
            Answer was created for this course
            Answer was created for this course
            Answer was created for this course
            Answer was created for this course
            Answer was created for this course
            Answer was created for this course
            ',
            'status' => 1
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.course_faq'));
        $this->assertEquals(
            'Course Faq is created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseFaqCanBeUpdated(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Sanctum::actingAs($user);
        $this->seed(CourseFaqSeeder::class);
        $courseFaq = CourseFaq::query()->first();
        $response = $this->put(route('course-faqs.update', $courseFaq->id), [
            'course_id' => $course->id,
            'question' => 'Question was created for this course',
            'answer' => 'Answer was created for this course',
            'status' => 0
        ]);
        $response->assertOk();
        $this->assertNotNull($response->json('data.course_faq'));
        $this->assertEquals(
            'Question was created for this course',
            $response->json('data.course_faq.question')
        );
        $this->assertEquals(
            'Answer was created for this course',
            $response->json('data.course_faq.answer')
        );
        $this->assertEquals(0, $response->json('data.course_faq.status'));
        $this->assertEquals(
            'Course Faq updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheCourseFaqIsNotFoundItSendsA404Response(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        Sanctum::actingAs($user);
        $response = $this->put(route('course-faqs.update', 45678), [
            'course_id' => $course->id,
            'question' => 'Question was created for this course',
            'answer' => 'Answer was created for this course',
            'status' => 0
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Course Faq Not Found', $response->json('message'));
    }

    /**
     * @test
     */
    public function itChecksThatCourseFaqCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $courseFaq = CourseFaq::factory()->create();
        $response = $this->delete(route('course-faqs.destroy', $courseFaq->id));
        $this->assertNull(
            CourseFaq::query()
                ->where('id', $courseFaq->id)
                ->first()
        );
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Course Faq deleted successfully',
            $response->json('message')
        );
    }
}
