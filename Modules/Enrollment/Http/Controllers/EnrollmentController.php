<?php

namespace Modules\Enrollment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Enrollment\Http\Requests\StoreEnrollmentRequest;
use Modules\Enrollment\Http\Requests\UpdateEnrollmentRequest;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Student\Entities\Student;
use Throwable;

class EnrollmentController extends Controller
{
    use EnrollmentTrait;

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
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateEnrollmentRequest $request, $id): JsonResponse
    {
        if (!($enrollment = $this->enrollmentRepo->findById($id))) {
            return $this->apiResponse([], 'Enrollment Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->enrollmentRepo->update(
            $id,
            $request->only('status', 'updated_by')
        );

        return $this->apiResponse(
            [
                'enrollment' => EnrollmentResource::make($enrollment->fresh())
            ],
            'Enrollment updated successfully'
        );
    }

    private function attachTags($request, $student)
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
