<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\UpdateEnrollmentRequest;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Package\Repositories\Interfaces\PackageCourseMappingRepositoryInterface;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Throwable;

class EnrollmentController extends Controller
{
    use EnrollmentTrait;

    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepo,
        private StudentController $studentController,
        private StudentRepositoryInterface $studentRepository,
        private Excel $excel,
        private PackageCourseMappingRepositoryInterface $packageCourseMappingRepo,
        private TagRepositoryInterface $tagRepo
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
        $this->studentController = $studentController;
        $this->studentRepository = $studentRepository;
        $this->excel = $excel;
        $this->packageCourseMappingRepo = $packageCourseMappingRepo;
        $this->tagRepo = $tagRepo;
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
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function show(Enrollment $enrollment): JsonResponse
    {
        return $this->apiResponse([
            'enrollment' => EnrollmentResource::make($enrollment)
        ]);
    }

    /**
     * @param StoreEnrollmentRequest $request
     * @return JsonResponse
     * @throws Throwable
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
            $enrollment = DB::transaction(function () use ($student, $request) {
                // Attach Tags to Student model
                $this->attachTags($request, $student);
                return $this->createCourseEnrollment($request, $student);
            });
            return $this->apiResponse(
                [
                    'enrollment' => EnrollmentResource::make(
                        $enrollment->fresh()
                    )
                ],
                'Enrollment created successfully',
                statusCode: 201
            );
        }

        $enrollment = DB::transaction(function () use ($student, $request) {
            $student = $this->studentRepository->create([
                'full_name' => $request['name'],
                'reg_code' => $this->studentController->generateRegistrationCode(),
                'email' => $request['email'],
                'phone' => $request['phone'],
                'password' => $this->studentController->generatePassword(
                    $request
                ),
                'status' => Student::ACTIVE,
                'created_by' => auth()->user()->id
            ]);
            // Attach Tags to Student model
            $this->attachTags($request, $student);
            return $this->createCourseEnrollment($request, $student);
        });
        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateEnrollmentRequest $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function update(
        UpdateEnrollmentRequest $request,
        Enrollment $enrollment
    ): JsonResponse {
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->enrollmentRepo->update(
            $enrollment->id,
            $request->only('status', 'updated_by')
        );

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment updated successfully'
        );
    }
}
