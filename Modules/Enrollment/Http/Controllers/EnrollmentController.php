<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Maatwebsite\Excel\Excel;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Exports\EnrollmentExport;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\UpdateEnrollmentRequest;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class EnrollmentController extends Controller
{
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private StudentController $studentController;
    private StudentRepositoryInterface $studentRepository;
    private Excel $excel;

    public function __construct(
        EnrollmentRepositoryInterface $enrollmentRepo,
        StudentController $studentController,
        StudentRepositoryInterface $studentRepository,
        Excel $excel
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
        $this->studentController = $studentController;
        $this->studentRepository = $studentRepository;
        $this->excel = $excel;
    }

    public function index()
    {
        return EnrollmentResource::collection(
            $this->enrollmentRepo->allWithSearch()
        );
    }

    /**
     * @param StoreEnrollmentRequest $request
     * @return JsonResponse
     */
    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        // checking if the email exists in students table
        if (
            $student = $this->studentRepository->find(
                'email',
                $request['email']
            )
        ) {
            $enrollment = $this->enrollmentRepo->create([
                'course_id' => $request['course_id'],
                'batch_id' => $request['batch_id'],
                'enrollment_code' => $this->generateEnrollmentCode(),
                'student_id' => $student->id,
                'package_id' => $request['package_id'],
                'status' => Enrollment::ACTIVE,
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'created_by' => $request['created_by']
            ]);
            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make($enrollment)
                ],
                'Enrollment created successfully',
                statusCode: 201
            );
        }

        $student = $this->studentRepository->create([
            'full_name' => $request['name'],
            'reg_code' => $this->studentController->generateRegistrationCode(),
            'email' => $request['email'],
            'phone' => $request['phone'],
            'password' => $request['password'],
            'status' => Student::ACTIVE,
            'created_by' => auth()->user()->id
        ]);

        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $request['course_id'],
            'batch_id' => $request['batch_id'],
            'enrollment_code' => $this->generateEnrollmentCode(),
            'student_id' => $student->id,
            'package_id' => $request['package_id'],
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['created_by']
        ]);
        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment)
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @return string
     */
    private function generateEnrollmentCode(): string
    {
        $lastEnrollment = $this->enrollmentRepo->last(['id']);

        if ($lastEnrollment !== null) {
            return 'EL-' . $lastEnrollment->id;
        }
        return 'EL-1000';
    }

    public function update(UpdateEnrollmentRequest $request, $id)
    {
        if (!$this->enrollmentRepo->findById($id)) {
            return $this->apiResponse([], 'Enrollment Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->enrollmentRepo->update(
            $id,
            $request->only('status', 'package_id', 'updated_by')
        );

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make(
                    $this->enrollmentRepo->findById($id)
                )
            ],
            'Enrollment updated successfully'
        );
    }

    public function export()
    {
        return $this->excel->download(
            new EnrollmentExport($this->enrollmentRepo),
            'enrollments.csv',
            Excel::CSV
        );
    }
}
