<?php

namespace Tests\Feature\CourseFaq;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Course\Entities\Course;
use Modules\CourseFaq\Entities\CourseFaq;
use Tests\TestCase;

class CourseFaqControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllCourseFaqsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        CourseFaq::factory()
            ->count(5)
            ->create();
        $response = $this->get(route('course-faqs.index'));
        $response->assertOk();
        $response->assertJsonCount(5, 'data');
        $this->assertEquals(5, $response->json('meta.total'));
        $this->assertDatabaseCount('course_faqs', 5);
    }

    /**
     * @test
     */
    public function itSearchListOfCourseFaqs(): void
    {
        Sanctum::actingAs(User::factory()->create());
        CourseFaq::factory()->create(['question' => 'Umair']);
        CourseFaq::factory()->create(['question' => 'Yasir Raza']);
        CourseFaq::factory()->create(['question' => 'Umair1']);
        CourseFaq::factory()->create(['question' => 'Masir Ali']);
        $response = $this->get(
            route('course-faqs.index', ['search' => 'Umair'])
        );
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itCheckThatCourseFaqCanBeStored(): void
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
        Sanctum::actingAs(User::factory()->create());
        $courseFaq = CourseFaq::factory()->create();
        $response = $this->put(route('course-faqs.update', $courseFaq->id), [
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
        Sanctum::actingAs(User::factory()->create());
        $response = $this->put(route('course-faqs.update', 45678));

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
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Course Faq deleted successfully',
            $response->json('message')
        );
        $this->assertSoftDeleted('course_faqs', ['id' => $courseFaq->id]);
    }
}
