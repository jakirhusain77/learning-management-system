<?php

namespace Tests\Feature\Students;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EnrollmentQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Package\Entities\Package;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     */
    public function itListsAllStudentsInPaginateWay(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Student::factory()
            ->count(3)
            ->create();
        $response = $this->get(route('students.index'));
        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta.active_student'));
        $this->assertNotNull($response->json('meta.deactive_student'));
        $this->assertEquals(3, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
        $course1 = Course::factory()->create();
        Student::factory()
            ->count(3)
            ->has(Enrollment::factory())
            ->create();
        $student = Student::factory()
            ->has(
                Enrollment::factory([
                    'course_id' => $course->id
                ])
            )
            ->create();
        Student::factory()
            ->has(
                Enrollment::factory([
                    'course_id' => $course1->id
                ])
            )
            ->create();
        $response = $this->post(
            route('students.filters.index', [
                'course_id' => [$course->id, $course1->id]
            ])
        );
        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertNotNull('data.0.id');
        $this->assertNotNull('data.0.reg_code');
        $this->assertNotNull('data.0.full_name');
        $this->assertNotNull('data.0.email');
        $this->assertNotNull('data.0.phone');
        $this->assertNotNull('data.0.date_of_birth');
        $this->assertNotNull('data.0.gender');
        $this->assertEquals(
            $student->enrollments->first()->course->id,
            $course->id
        );
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo1WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 2
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 1,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 1,
            'answer' => 'test1'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 1,
                    'question_operator' => 'and',
                    'options' => ['test', 'test1']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo1WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 2
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 1,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 1,
            'answer' => 'test1'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 1,
                    'question_operator' => 'and',
                    'options' => ['test', '876vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo1WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 2
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 1,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 1,
                    'question_operator' => 'or',
                    'options' => ['test', 'test1']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo2WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 3
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 2,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 2,
            'answer' => 'test2'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 2,
                    'question_operator' => 'and',
                    'options' => ['test', 'test2']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo2WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 3
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 2,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 2,
            'answer' => 'test2'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 2,
                    'question_operator' => 'and',
                    'options' => ['test', '876vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo2WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 3
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 2,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 2,
                    'question_operator' => 'or',
                    'options' => ['test', 'test2']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo3WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 4
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 3,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 3,
            'answer' => 'test3'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 3,
                    'question_operator' => 'and',
                    'options' => ['test', 'test3']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo3WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 4
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 3,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 3,
            'answer' => 'test3'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 3,
                    'question_operator' => 'and',
                    'options' => ['test', '876vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo3WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 4
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 3,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 3,
                    'question_operator' => 'or',
                    'options' => ['test', 'test3']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo4WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(4)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 5
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 4,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 4,
            'answer' => 'test4'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 4,
                    'question_operator' => 'and',
                    'options' => ['test', 'test4']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo4WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 5
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 4,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 4,
            'answer' => 'test4'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 4,
                    'question_operator' => 'and',
                    'options' => ['test', '876vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo4WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 5
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 4,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 4,
                    'question_operator' => 'or',
                    'options' => ['test', 'test4']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo5WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(5)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 6
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 5,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 5,
            'answer' => 'test5'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 5,
                    'question_operator' => 'and',
                    'options' => ['test', 'test5']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo5WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 6
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 5,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 5,
            'answer' => 'test5'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 5,
                    'question_operator' => 'and',
                    'options' => ['test', '876vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo5WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(3)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 6
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 5,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 5,
                    'question_operator' => 'or',
                    'options' => ['test', 'test5']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo6WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 6,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 6,
            'answer' => 'test6'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 6,
                    'question_operator' => 'and',
                    'options' => ['test', 'test6']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo6WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 6,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 6,
            'answer' => 'test6'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 6,
                    'question_operator' => 'and',
                    'options' => ['test', '876vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo6WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 6,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 6,
                    'question_operator' => 'or',
                    'options' => ['test', 'test6']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo7WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 7,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 7,
            'answer' => 'test7'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 7,
                    'question_operator' => 'and',
                    'options' => ['test', 'test7']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo7WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 7,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 7,
            'answer' => 'test7'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 7,
                    'question_operator' => 'and',
                    'options' => ['test', '877vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo7WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 7,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 7,
                    'question_operator' => 'or',
                    'options' => ['test', 'test7']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo8WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 8,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 8,
            'answer' => 'test8'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 8,
                    'question_operator' => 'and',
                    'options' => ['test', 'test8']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo8WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 8,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 8,
            'answer' => 'test8'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 8,
                    'question_operator' => 'and',
                    'options' => ['test', '878vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo8WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 8,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 8,
                    'question_operator' => 'or',
                    'options' => ['test', 'test8']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo9WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 9,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 9,
            'answer' => 'test9'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 9,
                    'question_operator' => 'and',
                    'options' => ['test', 'test9']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo9WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 9,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 9,
            'answer' => 'test9'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 9,
                    'question_operator' => 'and',
                    'options' => ['test', '879vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo9WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 9,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 9,
                    'question_operator' => 'or',
                    'options' => ['test', 'test9']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo10WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 10,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 10,
            'answer' => 'test10'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 10,
                    'question_operator' => 'and',
                    'options' => ['test', 'test10']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo10WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 10,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 10,
            'answer' => 'test10'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 10,
                    'question_operator' => 'and',
                    'options' => ['test', '8710vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo10WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 10,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 10,
                    'question_operator' => 'or',
                    'options' => ['test', 'test10']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo11WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 11,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 11,
            'answer' => 'test11'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 11,
                    'question_operator' => 'and',
                    'options' => ['test', 'test11']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo11WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 11,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 11,
            'answer' => 'test11'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 11,
                    'question_operator' => 'and',
                    'options' => ['test', '8711vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo11WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 11,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 11,
                    'question_operator' => 'or',
                    'options' => ['test', 'test11']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo12WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 12,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 12,
            'answer' => 'test12'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 12,
                    'question_operator' => 'and',
                    'options' => ['test', 'test12']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo12WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 12,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 12,
            'answer' => 'test12'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 12,
                    'question_operator' => 'and',
                    'options' => ['test', '8712vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo12WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 12,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 12,
                    'question_operator' => 'or',
                    'options' => ['test', 'test12']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo13WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 13,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 13,
            'answer' => 'test13'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 13,
                    'question_operator' => 'and',
                    'options' => ['test', 'test13']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo13WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 13,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 13,
            'answer' => 'test13'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 13,
                    'question_operator' => 'and',
                    'options' => ['test', '8713vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo13WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 13,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 13,
                    'question_operator' => 'or',
                    'options' => ['test', 'test13']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo14WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 14,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 14,
            'answer' => 'test14'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 14,
                    'question_operator' => 'and',
                    'options' => ['test', 'test14']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo14WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 14,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 14,
            'answer' => 'test14'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 14,
                    'question_operator' => 'and',
                    'options' => ['test', '8714vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo14WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 14,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 14,
                    'question_operator' => 'or',
                    'options' => ['test', 'test14']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo15WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 15,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 15,
            'answer' => 'test15'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 15,
                    'question_operator' => 'and',
                    'options' => ['test', 'test15']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo15WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 15,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 15,
            'answer' => 'test15'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 15,
                    'question_operator' => 'and',
                    'options' => ['test', '8715vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo15WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 15,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 15,
                    'question_operator' => 'or',
                    'options' => ['test', 'test15']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo16WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 16,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 16,
            'answer' => 'test16'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 16,
                    'question_operator' => 'and',
                    'options' => ['test', 'test16']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo16WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 16,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 16,
            'answer' => 'test16'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 16,
                    'question_operator' => 'and',
                    'options' => ['test', '8716vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo16WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 16,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 16,
                    'question_operator' => 'or',
                    'options' => ['test', 'test16']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo17WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 17,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 17,
            'answer' => 'test17'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 17,
                    'question_operator' => 'and',
                    'options' => ['test', 'test17']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itReturnsZeroByQuestionNo17WithAndOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 17,
            'answer' => 'test'
        ]);
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 17,
            'answer' => 'test17'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 17,
                    'question_operator' => 'and',
                    'options' => ['test', '8717vhgs']
                ]
            ]
        ]);
        $response->assertOk()->assertJsonCount(0, 'data');
    }

    /**
     * @test
     */
    public function itFiltersByQuestionNo17WithOrOperator(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        Student::factory()
            ->count(2)
            ->has(
                EnrollmentQuestionAnswer::factory([
                    'question_id' => 1
                ])
            )
            ->create();
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 17,
            'answer' => 'test'
        ]);
        $response = $this->post(route('students.filters.index'), [
            'data' => [
                [
                    'question_id' => 17,
                    'question_operator' => 'or',
                    'options' => ['test', 'test17']
                ]
            ]
        ]);
        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.reg_code', $student->reg_code)
            ->assertJsonPath('data.0.full_name', $student->full_name)
            ->assertJsonPath('data.0.email', $student->email)
            ->assertJsonPath('data.0.phone', $student->phone)
            ->assertJsonPath('data.0.date_of_birth', $student->date_of_birth)
            ->assertJsonPath('data.0.gender', $student->gender);
    }

    /**
     * @test
     */
    public function itSearchListOfStudents(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Student::factory()->create(['full_name' => 'Umair123']);
        Student::factory()->create(['full_name' => 'Yasir Raza']);
        Student::factory()->create(['full_name' => 'Umair123']);
        Student::factory()->create(['full_name' => 'Masir Ali']);
        $response = $this->get(
            route('students.index', ['search' => 'Umair12'])
        );
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
        $this->assertNotNull($response->json('meta.total'));
        $this->assertNotNull($response->json('meta'));
    }

    /**
     * @test
     */
    public function itGivesBackSingleStudent(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        $student = Student::factory()
            ->hasEnrollmentQuestionAnswers(3)
            ->create();
        // Simple course enrollments
        Enrollment::factory()
            ->count(2)
            ->create([
                'student_id' => $student->id,
                'package_id' => null,
                'bootcamp_name' => null,
                'bootcamp_id' => null
            ]);
        // Package Enrollments
        Enrollment::factory()
            ->count(2)
            ->create([
                'student_id' => $student->id,
                'batch_id' => null,
                'bootcamp_name' => null,
                'bootcamp_id' => null
            ]);

        // Bootcamp Enrollments
        Enrollment::factory()
            ->count(2)
            ->create([
                'student_id' => $student->id,
                'package_id' => null
            ]);
        $response = $this->get(route('students.show', $student->id));

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.enrollments')
            ->assertJsonCount(3, 'data.enrollment_form_data')
            ->assertJsonCount(2, 'data.packages')
            ->assertJsonCount(2, 'data.bootcamps');
        $this->assertNotNull($response->json('data.student'));
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itGivesBackStudentProfile(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $response = $this->get(route('students.profile.show', $student->id));
        $response->assertOk();
        $this->assertNotNull($response->json('data.profile'));
        $this->assertEquals('success', $response->json('status'));
        $this->assertEquals($student->id, $response->json('data.profile.id'));
        $this->assertEquals(
            $student->reg_code,
            $response->json('data.profile.reg_code')
        );
        $this->assertEquals(
            $student->email,
            $response->json('data.profile.email')
        );
        $this->assertEquals(
            $student->phone,
            $response->json('data.profile.phone')
        );
        $this->assertEquals(
            $student->date_of_birth,
            $response->json('data.profile.date_of_birth')
        );
        $this->assertEquals(
            $student->address,
            $response->json('data.profile.address')
        );
        $this->assertEquals(
            $student->gender,
            $response->json('data.profile.gender')
        );
        $this->assertEquals(
            $student->linked_in_link,
            $response->json('data.profile.linked_in_link')
        );
        $this->assertEquals(
            $student->city,
            $response->json('data.profile.city')
        );
        $this->assertEquals(
            $student->state,
            $response->json('data.profile.state')
        );
        $this->assertEquals(
            $student->country,
            $response->json('data.profile.country')
        );
    }

    /**
     * @test
     */
    public function itListsAllTheStudentEnrollmentFormDataQuestionsAndAnswers(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        $student = Student::factory()->create();
        EnrollmentQuestionAnswer::factory()->create([
            'student_id' => $student->id,
            'question_id' => 1,
            'answer' => 'test1'
        ]);
        $response = $this->get(
            route('students.enrollment-form-data', $student->id)
        );
        $response->assertOk()->assertJsonCount(17, 'data.enrollment_form_data');
        $this->assertNotNull('data.enrollment_form_data.0.answer');
        $this->assertEquals('Success', $response->json('message'));
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itListsAllTheStudentSimplePackageAndBootcampEnrollments(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        // Simple course enrollments
        Enrollment::factory()
            ->count(2)
            ->create([
                'student_id' => $student->id,
                'package_id' => null,
                'bootcamp_name' => null,
                'bootcamp_id' => null
            ]);
        // Package Enrollments
        Enrollment::factory()
            ->count(2)
            ->create([
                'student_id' => $student->id,
                'batch_id' => null,
                'bootcamp_name' => null,
                'bootcamp_id' => null
            ]);

        // Bootcamp Enrollments
        Enrollment::factory()
            ->count(2)
            ->create([
                'student_id' => $student->id,
                'package_id' => null
            ]);
        $response = $this->get(route('students.enrollments', $student->id));
        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.enrollments')
            ->assertJsonCount(2, 'data.packages')
            ->assertJsonCount(2, 'data.bootcamps');
        $this->assertNotNull('data.enrollments');
        $this->assertNotNull('data.packages');
        $this->assertNotNull('data.bootcamp');
        $this->assertEquals('Success', $response->json('message'));
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itListsAllTheStudentPackageEnrollments(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $package = Package::factory()->create();
        $student = Student::factory()->create();
        // Package Enrollments
        Enrollment::factory()
            ->count(4)
            ->create([
                'student_id' => $student->id,
                'batch_id' => null,
                'bootcamp_name' => null,
                'bootcamp_id' => null,
                'package_id' => $package->id
            ]);
        $response = $this->get(
            route('students.package.enrollments', [$package->id, $student->id])
        );
        $response
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.package.id', $package->id);
        $this->assertNotNull('data');
    }

    /**
     * @test
     */
    public function itListsAllTheStudentBootcampEnrollments(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        // Bootcamp Enrollments
        Enrollment::factory()
            ->count(4)
            ->create([
                'student_id' => $student->id,
                'package_id' => null,
                'bootcamp_id' => 100,
                'bootcamp_name' => 'test 1'
            ]);
        $response = $this->get(
            route('students.bootcamp.enrollments', [100, $student->id])
        );
        $response
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.bootcamp_id', 100);
        $this->assertNotNull('data');
    }

    /**
     * @test
     */
    public function itCheckThatStudentCanBeStoredWithPassword(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $response = $this->post(route('students.store'), [
            'full_name' => 'Test student name',
            'email' => 'test@admin.com',
            'phone' => '+98732918723',
            'password' => 'Test student name',
            'password_confirmation' => 'Test student name',
            'status' => 2,
            'kanboard_id' => 1,
            'forum_id' => 1,
            'forum_pass' => 'password'
        ]);

        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.student'));
        $this->assertEquals(
            'Student created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            'Test student name',
            $response->json('data.student.full_name')
        );
        $this->assertEquals(2, $response->json('data.student.status'));
        $this->assertEquals(
            'test@admin.com',
            $response->json('data.student.email')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentCanBeStoredAndTagsCanBeAttached(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        Mail::fake();
        $response = $this->post(route('students.store'), [
            'full_name' => 'Test student name',
            'email' => 'test@admin.com',
            'phone' => '+98732918723',
            'status' => 2,
            'kanboard_id' => 1,
            'forum_id' => 1,
            'forum_pass' => 'password',
            'tags' => [
                ['key' => $tag1->id, 'value' => $tag1->name],
                ['key' => $tag2->id, 'value' => $tag2->name],
                ['key' => 0, 'value' => 'test 12']
            ]
        ]);
        Mail::assertQueued(StudentPasswordGeneration::class);

        $response->assertStatus(201)->assertJsonCount(3, 'data.student.tags');
        $this->assertNotNull($response->json('data.student'));
        $this->assertEquals(
            'Student created successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itCheckThatStudentCanBeStoredWithOutPassword(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Mail::fake();
        $response = $this->post(route('students.store'), [
            'full_name' => 'Test student name',
            'email' => 'test@admin.com',
            'phone' => '+98732918723',
            'status' => 2
        ]);

        Mail::assertQueued(StudentPasswordGeneration::class);
        $response->assertStatus(201);
        $this->assertNotNull($response->json('data.student'));
        $this->assertEquals(
            'Student created successfully',
            $response->json('message')
        );
        $this->assertEquals(
            'Test student name',
            $response->json('data.student.full_name')
        );
        $this->assertEquals(2, $response->json('data.student.status'));
        $this->assertEquals(
            'test@admin.com',
            $response->json('data.student.email')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentCanBeUpdated(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $tag1 = Tag::factory()->create(['created_by' => $user]);
        $tag2 = Tag::factory()->create(['created_by' => $user]);
        $student = Student::factory()->create();
        $response = $this->put(route('students.update', $student->id), [
            'student_id' => $student->id,
            'full_name' => 'Test student name',
            'phone' => '+98732918723',
            'status' => 2,
            'tags' => [
                ['key' => $tag1->id, 'value' => $tag1->name],
                ['key' => $tag2->id, 'value' => $tag2->name],
                ['key' => 0, 'value' => 'test 12']
            ]
        ]);
        $response->assertOk()->assertJsonCount(3, 'data.student.tags');
        $this->assertNotNull($response->json('data.student'));
        $this->assertEquals(
            'Test student name',
            $response->json('data.student.full_name')
        );

        $this->assertEquals(
            '+98732918723',
            $response->json('data.student.phone')
        );
        $this->assertEquals(
            'Student updated successfully',
            $response->json('message')
        );
        $this->assertEquals('success', $response->json('status'));
    }

    /**
     * @test
     */
    public function itChecksThatWhenTheStudentIsNotFoundItSendsA404Response(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();

        $response = $this->put(route('students.update', 45678), [
            'student_id' => $student->id,
            'full_name' => 'Test student name',
            'email' => 'test@admin.com',
            'phone' => '+98732918723',
            'status' => 2
        ]);

        $response->assertStatus(404);
        $this->assertEquals('error', $response->json('status'));
        $this->assertEquals('Student Not Found', $response->json('message'));
    }

    /**
     * @test
     */
    public function itChecksThatStudentCanBeDeleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create();
        $response = $this->delete(route('students.destroy', $student->id));
        $this->assertNull(
            Student::query()
                ->where('id', $student->id)
                ->first()
        );
        $this->assertEquals([], $response->json('data'));
        $this->assertEquals(
            'Student deleted successfully',
            $response->json('message')
        );
    }

    /**
     * @test
     */
    public function itCheckThatStudentSmallSearchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Student::factory()
            ->count(5)
            ->create(['full_name' => 'Ameer']);
        Student::factory()
            ->count(5)
            ->create(['full_name' => 'Noor']);
        $response = $this->get(route('students.search', ['search' => 'A']));
        $response->assertOk()->assertJsonCount(5, 'data');
    }

    /**
     * @test
     */
    public function itCheckThatStudentSmallCustomSearchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $student = Student::factory()->create(['full_name' => 'Ameer']);
        Student::factory()->create(['full_name' => 'Ali']);
        Student::factory()->create(['full_name' => 'Azhar']);
        Student::factory()
            ->count(5)
            ->create(['full_name' => 'Noor']);
        $response = $this->get(
            route('students.custom.search', ['search' => 'A'])
        );
        $response->assertOk()->assertJsonCount(3);
        $this->assertEquals(
            $student->full_name . '/' . $student->reg_code,
            $response->json()[0]['pattern']
        );
    }

    /**
     * @test
     */
    public function itReturnsStudentEnrollmentAssignmentWithSearch(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $enrollment = Enrollment::factory()->create();
        $topic = Topic::factory()->create(['title' => 'Test']);
        $assignment = Assignment::factory()->create([
            'topic_id' => $topic->id
        ]);

        StudentAssignment::factory()->create([
            'enrollment_id' => $enrollment->id,
            'assignment_id' => $assignment->id
        ]);

        StudentAssignment::factory()
            ->count(3)
            ->create(['enrollment_id' => $enrollment->id]);

        $response = $this->get(
            route('students.enrollments.assignments', [
                'enrollment' => $enrollment->id,
                'search' => 'test'
            ])
        )->assertJsonCount(1, 'data');

        $this->assertDatabaseCount('student_assignments', 4);
    }

    /**
     * @test
     */
    public function itChecksIfStudentActivationWorks(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $student1 = Student::factory()->create(['status' => 0]);
        $student2 = Student::factory()->create(['status' => 0]);
        $student3 = Student::factory()->create(['status' => 0]);

        $response = $this->post(
            route('students.active', [
                'student_ids[0]' => $student1->id,
                'student_ids[1]' => $student2->id
            ])
        )->assertOk();

        $this->assertEquals(2, $response->json('data'));
    }

    /**
     * @test
     */
    public function itChecksIfStudentDeactivationWorks(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $student1 = Student::factory()->create(['status' => 1]);
        $student2 = Student::factory()->create(['status' => 1]);

        Enrollment::factory()->create([
            'student_id' => $student1->id,
            'status' => Enrollment::ACTIVE
        ]);
        Enrollment::factory()->create([
            'student_id' => $student1->id,
            'status' => Enrollment::ACTIVE
        ]);

        $response = $this->post(
            route('students.deactive', [
                'student_ids[0]' => $student1->id,
                'student_ids[1]' => $student2->id
            ])
        )->assertOk();

        $this->assertEquals([2, 2], $response->json('data'));
    }

    /**
     * @test
     */
    public function itChecksStudentsCountIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Student::factory()->create([
            'status' => Student::ACTIVE
        ]);
        Student::factory()->create([
            'status' => Student::DISABLED
        ]);

        $response = $this->post(route('students.count'));
        $response->assertOk();
        $response->assertJsonCount(2, 'data');
    }

    /**
     * @test
     */
    public function itCheckThatStudentDashboardListDataIsFine(): void
    {
        Sanctum::actingAs(User::factory()->create());

        Student::factory()
            ->has(
                Enrollment::factory()->has(
                    StudentAssignment::factory([
                        'status' => StudentAssignment::STATUS_SUBMITTED
                    ])->count(3),
                    'studentAssignments'
                )
            )
            ->create(['full_name' => 'Umair Raza 1']);

        $studentWithPendingAssignments = Student::factory()
            ->has(
                Enrollment::factory()->has(
                    StudentAssignment::factory([
                        'status' => StudentAssignment::STATUS_ACTIVE
                    ])->count(2),
                    'studentAssignments'
                )
            )
            ->create(['full_name' => 'Umair Raza 2']);

        Student::factory()
            ->has(
                Enrollment::factory()->has(
                    StudentAssignment::factory([
                        'status' => StudentAssignment::STATUS_EVALUATED
                    ]),
                    'studentAssignments'
                )
            )
            ->create(['full_name' => 'Umair Raza 3']);

        $response = $this->get(route('students.dashboard.list'))->assertOk();
        $this->assertCount(3, $response->json('data.students'));
        $this->assertEquals(2, $response->json('data.pie.1.1'));
        $this->assertEquals(3, $response->json('data.pie.2.1'));
        $this->assertEquals(6, $response->json('data.pie.3.1'));
        $this->assertEquals(
            $studentWithPendingAssignments->id,
            $response->json('data.students.0.id')
        );
        $this->assertEquals(2, $response->json('data.students.0.Pending'));
        $this->assertEquals(2, $response->json('data.students.0.Total'));
    }
}
