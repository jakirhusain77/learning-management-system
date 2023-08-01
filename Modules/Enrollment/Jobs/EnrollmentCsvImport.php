<?php

namespace Modules\Enrollment\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use Modules\Enrollment\Emails\EnrollmentCreated;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class EnrollmentCsvImport implements ShouldQueue
{
    use Dispatchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels,
        EnrollmentTrait,
        kanboardTrait;

    public function __construct(
        private $user,
        private $fileS3Url,
        private $importFileContent,
        private $ip,
        private StudentRepositoryInterface $studentRepository,
        private EnrollmentRepositoryInterface $enrollmentRepo
    ) {
    }

    public function handle()
    {
        $reader = Reader::createFromString($this->importFileContent);

        $reader->setHeaderOffset(0);

        $creationCount = 0;
        foreach ($reader->getRecords() as $row) {
            // checking if the email exists in students table
            if (
                $student = $this->studentRepository->find(
                    'email',
                    $row['Email']
                )
            ) {
                // check if same course, batch exist for same student
                $check = Enrollment::query()
                    ->where('course_id', $row['Course'])
                    ->where('batch_id', $row['Batch'])
                    ->where('student_id', $student->id)
                    ->first();

                // if we don't found any enrollment with this course and batch then create the enrollment
                if (is_null($check)) {
                    $this->createCourseEnrollment($row, $student);
                    $creationCount++;
                }
            } else {
                $student = $this->studentRepository->create([
                    'full_name' => $row['Full Name'],
                    'reg_code' => " ",
                    'email' => $row['Email'],
                    'phone' => $row['Phone'],
                    'password' => app(
                        StudentController::class
                    )->generatePassword([
                        'email' => $row['Email'],
                        'full_name' => $row['Full Name']
                    ]),
                    'status' => Student::ACTIVE,
                    'created_by' => $this->user->id
                ]);
                $student->update([
                    'reg_code' => app(
                        StudentController::class
                    )->generateRegistrationCode($student->id)
                ]);

                $this->createCourseEnrollment($row, $student);
                $creationCount++;
            }
        }

        if ($creationCount > 0) {
            EnrollmentCSVReport::query()->create([
                'user_id' => $this->user->id,
                'file_name' => $this->fileS3Url,
                'IP' => $this->ip
            ]);
        }
    }

    /**
     * @param $row
     * @param $student
     * @return void
     * @throws RequestException
     */
    public function createCourseEnrollment($row, $student): void
    {
        if($row['Reference Package'] != ''){
            $enrollment = $this->enrollmentRepo->create([
                'course_id' => $row['Course'],
                'reference_package' => $row['Reference Package'],
                'type' => Enrollment::NORMAL_ENROLLMENT,
                'student_id' => $student->id,
                'status' => Enrollment::ACTIVE,
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'created_by' => $this->user->id
            ]);
        } else{
            $enrollment = $this->enrollmentRepo->create([
                'course_id' => $row['Course'],
                'type' => Enrollment::NORMAL_ENROLLMENT,
                'student_id' => $student->id,
                'status' => Enrollment::ACTIVE,
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'created_by' => $this->user->id
            ]);
        }

        $this->enrollmentRepo->update($enrollment->id, [
            'batch_id' => $row['Batch'],
            'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                $enrollment->id,
                $row['Course'],
                $row['Batch']
            )
        ]);

        //Adding new enrolled student in project group
        $project = Project::query()
            ->where('course_id', $row['Course'])
            ->where('batch_id', $row['Batch'])
            ->first();
        // if ($project) {
        //     if (is_null($enrollment->student->kanboard_id)) {
        //         $createUserResponse = $this->createUser([
        //             'username' => $enrollment->student->email,
        //             'name' => $enrollment->student->full_name,
        //             'email' => $enrollment->student->email,
        //             'role' => 'app-user',
        //             'password' => 'lsmentoradmin'
        //         ]);
        //         $kanboardId = $createUserResponse->json('result');
        //         if ($kanboardId !== false) {
        //             $enrollment->student->update([
        //                 'kanboard_id' => $kanboardId
        //             ]);
        //             $this->addGroupMember($project->kan_group_id, $kanboardId);
        //         }
        //     } else {
        //         $this->addGroupMember(
        //             $project->kan_group_id,
        //             $enrollment->student->kanboard_id
        //         );
        //     }
        // }

        // sending the mail
        Mail::to($student->email)->send(
            new EnrollmentCreated($enrollment->fresh())
        );
    }
}
