<?php

namespace Modules\Enrollment\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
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

class EnrollmentImport implements
    ToCollection,
    WithChunkReading,
    WithHeadingRow,
    SkipsOnError,
    SkipsOnFailure
{
    use Importable, SkipsErrors, SkipsFailures, EnrollmentTrait, kanboardTrait;

    public function __construct(
        private int $authID,
        private string $importedFileS3Path,
        private $ip,
        private StudentRepositoryInterface $studentRepository,
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private StudentController $studentController
    ) {
    }

    /**
     * @param Collection $collection
     */
    public function collection(Collection $collection)
    {
        Validator::make($collection->toArray(), [
            '*.email' => ['required', 'email'],
            '*.full_name' => ['required', 'string', 'max:255'],
            '*.phone' => ['required'],
            '*.course' => ['required', 'exists:courses,id'],
            '*.batch' => ['required', 'exists:course_batches,id'],
            '*.reference_package' => ['nullable', 'exists:packages,id']
        ])->validate();
        $creationCount = 0;
        foreach ($collection as $row) {
            // checking if the email exists in students table
            if (
                $student = $this->studentRepository->find(
                    'email',
                    $row['email']
                )
            ) {
                // check if same course, batch exist for same student
                $check = Enrollment::query()
                    ->where('course_id', $row['course'])
                    ->where('batch_id', $row['batch'])
                    ->where('student_id', $student->id)
                    ->first();

                // if we don't found any enrollment with this course and batch then create the enrollment
                if (is_null($check)) {
                    $this->createCourseEnrollment($row, $student);
                    $creationCount++;
                }
            } else {
                $student = $this->studentRepository->create([
                    'full_name' => $row['full_name'],
                    'reg_code' => " ",
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'password' => $this->studentController->generatePassword([
                        'email' => $row['email'],
                        'full_name' => $row['full_name']
                    ]),
                    'status' => Student::ACTIVE,
                    'created_by' => $this->authID
                ]);
                $student->update([
                    'reg_code' => $this->studentController->generateRegistrationCode($student->id)
                ]);

                $this->createCourseEnrollment($row, $student);
                $creationCount++;
            }
        }

        if ($creationCount > 0) {
            EnrollmentCSVReport::query()->create([
                'user_id' => $this->authID,
                'file_name' => $this->importedFileS3Path,
                'IP' => $this->ip
            ]);
        }
    }

    public function createCourseEnrollment($row, $student)
    {
        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $row['course'],
            'reference_package' => $row['reference_package'] ?? null,
            'type' => Enrollment::NORMAL_ENROLLMENT,
            'student_id' => $student->id,
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $this->authID
        ]);

        $this->enrollmentRepo->update($enrollment->id, [
            'batch_id' => $row['batch'],
            'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                $enrollment->id,
                $row['course'],
                $row['batch']
            )
        ]);

        //Adding new enrolled student in project group
        // $project = Project::query()
        //     ->where('course_id', $row['course'])
        //     ->where('batch_id', $row['batch'])
        //     ->first();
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
        Mail::to($student->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
            new EnrollmentCreated($enrollment->fresh())
        );
    }

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 200;
    }
}
