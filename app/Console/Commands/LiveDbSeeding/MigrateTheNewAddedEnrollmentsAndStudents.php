<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Symfony\Component\HttpFoundation\Exception\JsonException;

class MigrateTheNewAddedEnrollmentsAndStudents extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-enrollments-and-students-that-are-added-after-the-first-migration';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will add all the enrollments and students that are added after the migration';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        // ask for the enrollment last id
        $enrollmentLastId = (int)$this->ask('What is the last enrollment id?');
        $enrollmentFormLastId = (int)$this->ask(
            'What is the last enrollment form id?'
        );

        $this->migrateEnrollmentAndStudent($enrollmentLastId);
        $this->enrollmentFormMigrations($enrollmentFormLastId);
        return 0;
    }

    // write a function that will get all the enrollments from staging database using DB Facade with connection staging and insert them into the live database
    public function migrateEnrollmentAndStudent(int $enrollmentLastId): void
    {
        $this->alert('Enrollments migration Started ');
        $enrollments = DB::connection('staging')
            ->table('tbl_student_course_batch')
            ->whereNull('pkg_id')
            ->where('id', '>', $enrollmentLastId)
            ->orderByDesc('id')
            ->lazy(300);

        foreach ($enrollments as $enrollment) {
            // check if the student exists in the live database
            $student = Student::query()->find($enrollment->student_id);

            // if the student does not exist in the live database then insert the student
            if (!$student) {
                // get the student from staging database
                $student = DB::connection('staging')
                    ->table('tbl_students')
                    ->where('id', $enrollment->student_id)
                    ->first();
                Student::query()->insertGetId([
                    'id' => $student->id,
                    'reg_code' => $student->reg_code,
                    'full_name' => $student->fullname,
                    'email' => $student->student_email,
                    'address' => $student->student_address,
                    'phone' => $student->student_mobile ?? 918121020023,
                    'kanboard_id' => $student->kanboard_id,
                    'password' => bcrypt($student->tmp_student_password),
                    'forum_id' => $student->forum_id,
                    'forum_access_token' => $student->forum_access_token,
                    'forum_token_time' => $student->forum_token_insert,
                    'what_are_you_doing_currently' =>
                        $student->what_are_you_doing,
                    'forum_pass' => $student->forum_pass,
                    'status' => $this->checkStudentStatus($student->status),
                    'last_login' => $student->last_login,
                    'created_by' => 1,
                    'updated_by' => 1,
                    'created_at' => $student->added_date,
                    'updated_at' => $student->modified_date,
                    'lms_id' => $student->lms_id ?? null
                ]);
            }

            $newEnrollment = Enrollment::query()->create([
                'course_id' => $enrollment->course_name_id,
                'batch_id' =>
                    $enrollment->batch_name_id == 0
                        ? null
                        : $enrollment->batch_name_id,
                'status' => app(
                    MigrateLiveEnrollmentsData::class
                )->checkEnrollmentStatus($enrollment->status),
                'bootcamp_id' => $enrollment->bootcamp_id,
                'bootcamp_name' => $enrollment->bootcamp_name,
                'course_activated' => $enrollment->isCourse_activated === 'Y',
                'enrollment_code_created_at' =>
                    $enrollment->enrollcode_created_at,
                'course_expiry_date' => $enrollment->course_expiry_date,
                'enrollment_expire_at' => $enrollment->enrollment_expire_at,
                'student_id' => $enrollment->student_id,
                'package_id' => $enrollment->pkg_id,
                'is_certified' => app(
                    MigrateLiveEnrollmentsData::class
                )->checkEnrollmentCertifiedStatus($enrollment->certified),
                'course_plan_type_id' => $enrollment->course_plan_type_id,
                'reference_package' => $enrollment->packageRef,
                'passing_criteria' => $enrollment->passCriteria,
                'mcq_completed' => app(
                    MigrateLiveEnrollmentsData::class
                )->checkMcqCompletedStatus($enrollment->mcq_complete),
                'mcq_score' => $enrollment->mcq_score,
                'certified_by' => $enrollment->certified_by,
                'certified_datetime' => $enrollment->certified_datetime,
                'certificate_file' => $enrollment->certificatFile,
                'is_passing_condition_added' =>
                    $enrollment->passCondAddedInCat === 'Y',
                'request_for_certificate' => app(
                    MigrateLiveEnrollmentsData::class
                )->checkEnrollmentRequestForCertificateStatus(
                    $enrollment->reqForCertificate
                ),
                'current_percent' => $enrollment->current_percent,
                'subjective_passing_percent' => $enrollment->subPassPercent,
                'written_passing_percent' => $enrollment->wriPassPercent,
                'completed' =>
                    $enrollment->complete === 'Y'
                        ? Enrollment::COMPLETED
                        : Enrollment::NOT_COMPLETED,
                'completed_at' => $enrollment->complete_on,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $enrollment->added_date,
                'updated_at' => $enrollment->modified_date
            ]);

            // check if enrollment_code is not null then update the enrollment code
            if ($enrollment->enrollment_code) {
                $newEnrollment->update([
                    'enrollment_code' =>
                        'LS' .
                        '/' .
                        $newEnrollment->course_id .
                        '/' .
                        $newEnrollment->batch_id .
                        '/' .
                        $newEnrollment->id
                ]);
            }
        }

        $this->alert('Enrollments migration Ended ');
    }

    /**
     * @param $status
     * @return int
     */
    private function checkStudentStatus($status): int
    {
        if ($status === 'A') {
            return Student::ACTIVE;
        }
        if ($status === 'P') {
            return Student::PENDING;
        }

        return Student::DISABLED;
    }

    public function enrollmentFormMigrations($enrollmentFormLastId): void
    {
        $this->alert('Enrollment Form Started ');

        $answers = DB::connection('staging')
            ->table('tbl_enrollment_form')
            ->where('is_old_rec', '=', 'N')
            ->where('enrollmentform_id', '>', $enrollmentFormLastId)
            ->orderBy('enrollmentform_id')
            ->cursor();

        $questions = EnrollmentQuestion::query()->get(['id', 'question']);

        $questions = collect($questions);

        foreach ($answers as $answer) {
            try {
                if ($answer->student_id === 0) {
                    continue;
                }

                Student::query()
                    ->where('id', $answer->student_id)
                    ->orWhere('email', '=', $answer->email_id)
                    ->update([
                        'gender' => $answer->gender === 0 ? 'male' : 'female',
                        'date_of_birth' => $answer->birthday,
                        'father_name' => $answer->father,
                        'address' => $answer->address,
                        'pin_code' => $answer->zipcode,
                        'city' => $answer->city,
                        'state' => $answer->state,
                        'country' => $answer->country,
                        'linked_in_link' => $answer->linkedin_profile,
                        'enrollment_form_filled_at' => $answer->added_date,
                        'cv_title' => $answer->cv_title,
                        'id_image' => $answer->id_image,
                        'image' => $answer->image
                    ]);

                $questionsAnswers = DB::connection('staging')
                    ->table('tbl_enroll_form_entry_answers')
                    ->where('enroll_entry_id', $answer->enrollmentform_id)
                    ->get();

                if (!is_null($answer->know_abt_lawsikho)) {
                    try {
                        foreach (
                            json_decode($answer->know_abt_lawsikho)
                            as $id
                        ) {
                            try {
                                KnowAboutLawsikhoStudentAnswer::query()->insert(
                                    [
                                        'student_id' => $answer->student_id,
                                        'answer_id' => $id,
                                        'created_at' => now(),
                                        'updated_at' => now()
                                    ]
                                );
                            } catch (QueryException $e) {
                                $this->error($e->getMessage());
                                Log::channel('live-data-migration')->info(
                                    $e->getMessage()
                                );
                                $this->newLine(1);
                            }
                        }
                    } catch (JsonException $e) {
                        $this->error($e->getMessage());
                    }
                }

                foreach ($questionsAnswers as $data) {
                    $questionId = $questions->firstWhere(
                        'id',
                        '=',
                        $data->question_id
                    );

                    if (is_null($questionId)) {
                        continue;
                    }

                    if (Str::substr($data->users_response, 0, 1) === '[') {
                        EnrollmentQuestionAnswer::query()->insert([
                            'user_type' =>
                                EnrollmentQuestionAnswer::TYPE_STUDENT,
                            'student_id' => $answer->student_id,
                            'question_id' => $questionId->id,
                            'answer' => $data->users_response,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    } elseif (Str::contains($data->users_response, '[')) {
                        EnrollmentQuestionAnswer::query()->create([
                            'user_type' =>
                                EnrollmentQuestionAnswer::TYPE_STUDENT,
                            'student_id' => $answer->student_id,
                            'question_id' => $questionId->id,
                            'answer' => [
                                Str::remove(
                                    ']',
                                    Str::remove('[', $data->users_response)
                                )
                            ]
                        ]);
                    } else {
                        EnrollmentQuestionAnswer::query()->create([
                            'user_type' =>
                                EnrollmentQuestionAnswer::TYPE_STUDENT,
                            'student_id' => $answer->student_id,
                            'question_id' => $questionId->id,
                            'answer' => [$data->users_response]
                        ]);
                    }
                }
            } catch (QueryException $e) {
                $this->error($e->getMessage());
                Log::channel('live-data-migration')->info($e->getMessage());
                $this->newLine(1);
            }
        }
        $this->alert('Enrollment Form ended ');
    }
}
