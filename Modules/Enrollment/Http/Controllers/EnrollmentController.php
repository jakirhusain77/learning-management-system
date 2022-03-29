<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel;
use Modules\Enrollment\Http\Requests\StoreBatchRequest;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\StorePackageEnrollmentRequest;
use Modules\Enrollment\Http\Requests\UpdateEnrollmentRequest;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class EnrollmentController extends Controller
{
    use EnrollmentTrait;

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
     * @param $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        if (!($enrollment = $this->enrollmentRepo->findById($id))) {
            return $this->apiResponse([], 'Enrollment Not Found', 'error', 404);
        }

        return $this->apiResponse([
            'enrollment' => EnrollmentResource::make($enrollment)
        ]);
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
            $enrollment = $this->createCourseEnrollment($request, $student);
            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make(
                        $this->enrollmentRepo->findById($enrollment->id)
                    )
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

        $enrollment = $this->createCourseEnrollment($request, $student);

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make(
                    $this->enrollmentRepo->findById($enrollment->id)
                )
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param StorePackageEnrollmentRequest $request
     * @return JsonResponse
     */
    public function storePackageEnrollment(
        StorePackageEnrollmentRequest $request
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id]);

        $packageCourses = $this->packageCourseMappingRepo->coursesWithSpecificPackage(
            $request['package_id']
        );
        foreach ($packageCourses as $course) {
            $this->createPackageEnrollment(
                $request,
                $course->course_id,
                $request['package_id']
            );
        }
        return $this->apiResponse(
            [],
            'Enrollments created successfully',
            statusCode: 201
        );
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

    /**
     * @param StoreBatchRequest $request
     * @return JsonResponse
     */
    public function addBatch(StoreBatchRequest $request): JsonResponse
    {
        foreach ($request->enrollment_ids as $enrollment) {
            $dbEnrollment = $this->enrollmentRepo->findById($enrollment);

            $this->enrollmentRepo->update($enrollment, [
                'batch_id' => $request['batch_id'],
                'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                    $enrollment,
                    $dbEnrollment->course->id,
                    $request['batch_id']
                )
            ]);
        }

        return $this->apiResponse(
            [],
            'Batch id added to enrollments successfully'
        );
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->enrollmentRepo->searchEnrollments());
    }
}
