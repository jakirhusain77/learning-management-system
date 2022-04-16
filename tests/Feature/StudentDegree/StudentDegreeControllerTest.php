<?php

namespace Tests\Feature\StudentDegree;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EnrollmentQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Student\Entities\Student;
use Tests\TestCase;

class StudentDegreeControllerTest extends TestCase
{
    use RefreshDatabase;
     /**
     * @test
     */
    public function itChecksGetAllStudentUniversityListIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        $question = EnrollmentQuestion::factory()->create([
            'question' => 'What are the educational degrees and diplomas that you hold?'
        ]);
        Student::factory()->count(30)->create();
        EnrollmentQuestionAnswer::factory()->count(20)->create();
        EnrollmentQuestionAnswer::factory()->create([
            'question_id' => $question->id
        ]);        
        $response = $this->get(route('degrees.index'));

        $response->assertStatus(200);       
        $response->assertOk()->assertJsonCount(1, 'data');
    }

    /**
     * @test
     */
    public function itChecksStatesListSearchIsWorking(): void
    {
        Sanctum::actingAs(User::factory()->create());
        app(DatabaseSeeder::class)->call(EnrollmentQuestionSeeder::class);
        $question = EnrollmentQuestion::factory()->create([
            'question' => 'What are the educational degrees and diplomas that you hold?'
        ]);
        Student::factory()->count(30)->create();
        EnrollmentQuestionAnswer::factory()->count(20)->create();
        $answer = EnrollmentQuestionAnswer::factory()->create([
            'question_id' => $question->id
        ]);     
        
        
        $response = $this->get(route('degrees.search', ['search' => $answer->answer]));

        $response->assertStatus(200);       
        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertEquals(
            $answer->answer,
            $response->json('data.0.answer')
        );
    }
}
