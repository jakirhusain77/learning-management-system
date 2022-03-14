<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Exports\EnrollmentExport;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\StorePackageEnrollmentRequest;
use Modules\Enrollment\Http\Requests\UpdateEnrollmentRequest;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class EnrollmentController extends Controller
{
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private StudentController $studentController;
    private StudentRepositoryInterface $studentRepository;
    private Excel $excel;
    private PackageCourseMappingRepositoryInterface $packageCourseMappingRepo;

    public function __construct(
        EnrollmentRepositoryInterface $enrollmentRepo,
        StudentController $studentController,
        StudentRepositoryInterface $studentRepository,
        Excel $excel,
        PackageCourseMappingRepositoryInterface $packageCourseMappingRepo
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
        $this->studentController = $studentController;
        $this->studentRepository = $studentRepository;
        $this->excel = $excel;
        $this->packageCourseMappingRepo = $packageCourseMappingRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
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
            $enrollment = $this->createEnrollment($request, $student);
            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make($enrollment)
                ],
                'Enrollment created successfully',
                statusCode: 201
            );
        }
        $password = Str::random(8);

        $student = $this->studentRepository->create([
            'full_name' => $request['name'],
            'reg_code' => $this->studentController->generateRegistrationCode(),
            'email' => $request['email'],
            'phone' => $request['phone'],
            'password' => Hash::make($password),
            'status' => Student::ACTIVE,
            'created_by' => auth()->user()->id
        ]);

        $enrollment = $this->createEnrollment($request, $student);

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment)
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param $request
     * @param $student
     * @return Model
     */
    public function createEnrollment($request, $student): Model
    {
        return $this->enrollmentRepo->create([
            'course_id' => $request['course_id'],
            'bootcamp_name' => $request['bootcamp_name'] ?? null,
            'enrollment_code' => $this->generateEnrollmentCode(),
            'student_id' => $student->id,
            'batch_id' => $request['batch_id'],
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['created_by']
        ]);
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

    /**
     * @param StorePackageEnrollmentRequest $request
     * @return JsonResponse
     */
    public function storePackage(
        StorePackageEnrollmentRequest $request
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id]);

        $packageCourses = $this->packageCourseMappingRepo->coursesWithSpecificPackage(
            $request['package_id']
        );
        foreach ($packageCourses as $course) {
            $this->createPackageEnrollment($request, $course->course_id);
        }
        return $this->apiResponse(
            [],
            'Enrollments created successfully',
            statusCode: 201
        );
    }

    /**
     * @param $request
     * @param $courseId
     * @return Model
     */
    public function createPackageEnrollment($request, $courseId): Model
    {
        return $this->enrollmentRepo->create([
            'course_id' => $courseId,
            'enrollment_code' => $this->generateEnrollmentCode(),
            'student_id' => $request['student_id'],
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['created_by']
        ]);
    }

    /**
     * @param UpdateEnrollmentRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateEnrollmentRequest $request, $id): JsonResponse
    {
        if (!$this->enrollmentRepo->findById($id)) {
            return $this->apiResponse([], 'Enrollment Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->enrollmentRepo->update(
            $id,
            $request->only('status', 'updated_by')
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
