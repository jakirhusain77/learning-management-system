<?php

namespace Modules\Enrollment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Enrollment\Emails\PackageEnrollmentCreated;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Exports\EnrollmentExport;
use Modules\Enrollment\Http\Requests\EnrollmentCsvImportRequest;
use Modules\Enrollment\Http\Requests\StoreBatchRequest;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\StorePackageEnrollmentRequest;
use Modules\Enrollment\Imports\EnrollmentImport;

trait EnrollmentTrait
{
    /**
     * @param StoreEnrollmentRequest $request
     * @param $student
     * @return Model
     */
    public function createCourseEnrollment(
        StoreEnrollmentRequest $request,
        $student
    ): Model {
        if (is_array($request->course_id)) {
            for ($i = 0; $i < count($request->course_id); $i++) {
                if ($request->has('batch_id')) {
                    $enrollment = $this->enrollmentRepo->create([
                        'course_id' => $request['course_id'][$i],
                        'reference_package' =>
                            $request['reference_package'] ?? null,
                        'bootcamp_name' => $request['bootcamp_name'] ?? null,
                        'batch_id' => $request['batch_id'],
                        'student_id' => $student->id,
                        'status' => Enrollment::ACTIVE,
                        'is_certified' => Enrollment::NOT_CERTIFIED,
                        'created_by' => $request['created_by']
                    ]);
                    $this->enrollmentRepo->update($enrollment->id, [
                        'batch_id' => $request['batch_id'],
                        'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                            $enrollment->id,
                            $request['course_id'][$i],
                            $request['batch_id']
                        )
                    ]);
                    return $enrollment;
                }
                return $this->enrollmentRepo->create([
                    'course_id' => $request['course_id'][$i],
                    'reference_package' =>
                        $request['reference_package'] ?? null,
                    'bootcamp_name' => $request['bootcamp_name'] ?? null,
                    'student_id' => $student->id,
                    'status' => Enrollment::ACTIVE,
                    'is_certified' => Enrollment::NOT_CERTIFIED,
                    'created_by' => $request['created_by']
                ]);
            }
        } else {
            if ($request->has('batch_id')) {
                $enrollment = $this->enrollmentRepo->create([
                    'course_id' => $request['course_id'],
                    'reference_package' =>
                        $request['reference_package'] ?? null,
                    'bootcamp_name' => $request['bootcamp_name'] ?? null,
                    'batch_id' => $request['batch_id'],
                    'student_id' => $student->id,
                    'status' => Enrollment::ACTIVE,
                    'is_certified' => Enrollment::NOT_CERTIFIED,
                    'created_by' => $request['created_by']
                ]);
                $this->enrollmentRepo->update($enrollment->id, [
                    'batch_id' => $request['batch_id'],
                    'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                        $enrollment->id,
                        $request['course_id'],
                        $request['batch_id']
                    )
                ]);
                return $enrollment;
            }
            return $this->enrollmentRepo->create([
                'course_id' => $request['course_id'],
                'reference_package' => $request['reference_package'] ?? null,
                'bootcamp_name' => $request['bootcamp_name'] ?? null,
                'student_id' => $student->id,
                'status' => Enrollment::ACTIVE,
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'created_by' => $request['created_by']
            ]);
        }
    }

    /**
     * @param int $enrollmentId
     * @param int $courseId
     * @param int $batchId
     * @return string
     */
    protected function generateEnrollmentCodeForCourse(
        int $enrollmentId,
        int $courseId,
        int $batchId
    ): string {
        return 'LS/' . $courseId . '/' . $batchId . '/' . $enrollmentId;
    }

    public function export()
    {
        return $this->excel->download(
            new EnrollmentExport($this->enrollmentRepo),
            'enrollments.csv',
            Excel::CSV
        );
    }

    /**
     * @param EnrollmentCsvImportRequest $request
     * @return JsonResponse
     */
    public function importFile(
        EnrollmentCsvImportRequest $request
    ): JsonResponse {
        $import = new EnrollmentImport(
            auth()->user()->id,
            $this->studentRepository,
            $this->enrollmentRepo,
            $this->studentController
        );
        try {
            $import->import($request->file('file'));
        } catch (ValidationException $e) {
            return $e->failures();
        }

        return $this->apiResponse('', 'Enrollments created by import file');
    }

    /**
     * @return JsonResponse
     */
    public function total(): JsonResponse
    {
        return $this->apiResponse([
            'total' => $this->enrollmentRepo->total(),
            'active' => $this->enrollmentRepo->active(),
            'deactive' => $this->enrollmentRepo->deactive()
        ]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function activate(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'exists:enrollments,id']
        ])->validate();

        $this->enrollmentRepo->activate($data['ids']);

        return $this->apiResponse([], 'Enrollment activated successfully');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function certify(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'enrollment_ids' => ['required', 'array'],
            'enrollment_ids.*' => ['required', 'exists:enrollments,id']
        ])->validate();

        $this->enrollmentRepo->updateCertifiedStatus(
            $data['enrollment_ids'],
            auth()->user()->id
        );

        return $this->apiResponse([], 'Enrollments certified successfully');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function updateCertifiedStatus(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'enrollment_id' => ['required', 'exists:enrollments,id'],
            'status' => [
                'required',
                Rule::in([Enrollment::CERTIFIED, Enrollment::NOT_CERTIFIED])
            ]
        ])->validate();

        $this->enrollmentRepo->update($data['enrollment_id'], [
            'is_certified' => $data['status'],
            'certified_by' => ($data['status'] = Enrollment::NOT_CERTIFIED
                ? null
                : auth()->user()->id),
            'certified_datetime' => ($data['status'] = Enrollment::NOT_CERTIFIED
                ? null
                : now())
        ]);

        return $this->apiResponse([], 'Enrollment status updated successfully');
    }

    /**
     * @param StoreBatchRequest $request
     * @return JsonResponse
     */
    public function addBatch(StoreBatchRequest $request): JsonResponse
    {
        foreach ($request->enrollment_ids as $enrollment) {
            $dbEnrollment = $this->enrollmentRepo->findById($enrollment);

            if ($dbEnrollment !== null) {
                $this->enrollmentRepo->update($enrollment, [
                    'batch_id' => $request['batch_id'],
                    'enrollment_code' => $this->generateEnrollmentCodeForCourse(
                        $enrollment,
                        $dbEnrollment->course->id,
                        $request['batch_id']
                    )
                ]);
            }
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

    /**
     * @param StorePackageEnrollmentRequest $request
     * @return JsonResponse
     */
    public function storePackageEnrollment(
        StorePackageEnrollmentRequest $request
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id]);

        // Getting all the course that are associated with the Package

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
     * @param $request
     * @param $courseId
     * @param $packageId
     */
    public function createPackageEnrollment(
        $request,
        $courseId,
        $packageId
    ): void {
        $enrollment = $this->enrollmentRepo->create([
            'course_id' => $courseId,
            'package_id' => $packageId,
            'student_id' => $request['student_id'],
            'status' => Enrollment::ACTIVE,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'created_by' => $request['created_by']
        ]);

        $this->enrollmentRepo->update($enrollment->id, [
            'enrollment_code' => $this->generateEnrollmentCodeForPackage(
                $enrollment->id
            )
        ]);

        Mail::to($enrollment->fresh()->student->email)->queue(
            new PackageEnrollmentCreated($enrollment->fresh())
        );
    }

    /**
     * @param int $enrollmentId
     * @return string
     */
    public function generateEnrollmentCodeForPackage(int $enrollmentId): string
    {
        return 'LS/BWAP/' . $enrollmentId;
    }

    /**
     * @param Request $request
     * @param Enrollment $enrollment
     * @return JsonResponse
     */
    public function updateMcq(
        Request $request,
        Enrollment $enrollment
    ): JsonResponse {
        $data = Validator::make($request->all(), [
            'mcq_score' => ['required', 'numeric', 'min:1', 'max:100'],
            'mcq_completed' => [
                'required',
                Rule::in([
                    Enrollment::MCQ_COMPLETED,
                    Enrollment::MCQ_NOT_COMPLETED
                ])
            ]
        ])->validate();

        $enrollment->update($data);

        return apiResponse([], 'Enrollment mcq score updated successfully');
    }

    /**
     * @return JsonResponse
     */
    public function enrollmentsDashboardData(): JsonResponse
    {
        return apiResponse([
            'total' => $this->enrollmentRepo
                ->allWithSearchWithOutPagination()
                ->count(),
            'students' => $this->studentRepository->totalStudents(),
            'bar' => [
                ['Days', 'Enrollment', 'Student'],
                [
                    '7 days',
                    $this->enrollmentRepo->totalEnrollmentsForLastSpecificDays(
                        7
                    ),
                    $this->studentRepository->totalStudentsForLastSpecificDays(
                        7
                    )
                ],
                [
                    '30 days',
                    $this->enrollmentRepo->totalEnrollmentsForLastSpecificDays(
                        30
                    ),
                    $this->studentRepository->totalStudentsForLastSpecificDays(
                        30
                    )
                ],
                [
                    '90 days',
                    $this->enrollmentRepo->totalEnrollmentsForLastSpecificDays(
                        90
                    ),
                    $this->studentRepository->totalStudentsForLastSpecificDays(
                        90
                    )
                ]
            ]
        ]);
    }

    protected function attachTags($request, $student)
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $student->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $student->tags()->attach($tag->id, []);
                }
            }
        }
    }
}
