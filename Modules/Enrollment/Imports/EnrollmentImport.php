<?php

namespace Modules\Enrollment\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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

    private StudentRepositoryInterface $studentRepository;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private int $authID;
    private StudentController $studentController;

    public function __construct(
        $authID,
        StudentRepositoryInterface $studentRepository,
        EnrollmentRepositoryInterface $enrollmentRepo,
        StudentController $studentController
    ) {
        $this->studentRepository = $studentRepository;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->authID = $authID;
        $this->studentController = $studentController;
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
        foreach ($collection as $row) {
            // checking if the email exists in students table
            if (
                $student = $this->studentRepository->find(
                    'email',
                    $row['email']
                )
            ) {
                 // check if same course, batch exist for same student
                $check = Enrollment::where('course_id', $row['course'])->where('batch_id', $row['batch'])->where('student_id', $student->id)->first();
                if($check){
                    // return apiResponse('', 'This Student Is Already Enrolled with same batch for this course, Please try with another batch');
                } else{
                    $enrollment = $this->createCourseEnrollment($row, $student);
                }
            } else {
                $password = Str::random(8);

                $student = $this->studentRepository->create([
                    'full_name' => $row['full_name'],
                    'reg_code' => $this->studentController->generateRegistrationCode(),
                    'email' => $row['email'],
                    'phone' => $row['phone'],
                    'password' => Hash::make($password),
                    'status' => Student::ACTIVE,
                    'created_by' => $this->authID
                ]);
                $this->createCourseEnrollment($row, $student);
            }
        }
    }

    public function createCourseEnrollment($row, $student)
    {
        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $row['course'],
            'reference_package' => $row['reference_package'] ?? null,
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
        $project = Project::query()
            ->where('course_id',$row['course'])
            ->where('batch_id',$row['batch'])
            ->first();
        if($project){
            if (is_null($enrollment->student->kanboard_id)) {
                $createUserResponse = $this->createUser([
                    'username' => $enrollment->student->email,
                    'name' => $enrollment->student->full_name,
                    'email' => $enrollment->student->email,
                    'role' => 'app-user',
                    'password' => 'lsmentoradmin'
                ]);
                $kanboardId = $createUserResponse->json('result');
                $enrollment->student->update([
                    'kanboard_id' => $kanboardId
                ]);
                $addUser=$this->addGroupMember($project->kan_group_id, $kanboardId);
            } else {
                $addUser=$this->addGroupMember($project->kan_group_id, $enrollment->student->kanboard_id);
            }
        }
        // sending the mail
        Mail::to($student->email)->queue(
            new EnrollmentCreated($enrollment->fresh())
        );
    }

    /**
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000;
    }
}
