<?php

namespace Tests\Feature\Students;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EnrollmentQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Package\Entities\Package;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Entities\Student;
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
        $this->assertEquals(3, $response->json('meta.total'));
    }

    /**
     * @test
     */
    public function itFiltersByCourse(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $course = Course::factory()->create();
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
        $response = $this->post(
            route('students.filters.index', ['course_id' => $course->id])
        );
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
}
