<?php

namespace Modules\Student\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Student\Entities\Student;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Http\Resources\StudentIndexResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Http\Traits\StudentTrait;
use Throwable;

class StudentController extends Controller
{
    use StudentTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return StudentIndexResource::collection(
            $this->studentRepo->allWithSearch()
        );
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show(Student $student): JsonResponse
    {
        return $this->apiResponse([
            'student' => StudentResource::make($student),
            'enrollment_form_data' => $student
                ->enrollmentQuestionAnswers()
                ->chunkMap(function ($answer) {
                    return [
                        'question' => $answer->question->question,
                        'answer' => $answer->answer
                    ];
                }),
            'enrollments' => EnrollmentResource::collection(
                $this->studentSimpleEnrollment($student)
            ),
            'packages' => $this->studentPackageEnrollmentPackageNames($student),
            'bootcamps' => $this->studentBootcampsEnrollmentBootcampNames(
                $student
            )
        ]);
    }

    /**
     * @param StoreStudentRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $student = DB::transaction(function () use ($request) {
            $student = $this->studentRepo->create([
                'full_name' => $request->full_name,
                'reg_code' => $this->generateRegistrationCode(),
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->has('password')
                    ? Hash::make($request->password)
                    : $this->generatePassword($request),
                'status' => $request->status,
                'kanboard_id' => $request->kanboard_id ?? null,
                'forum_id' => $request->forum_id ?? null,
                'forum_pass' => $request->forum_pass ?? null,
                'forum_access_token' => $request->forum_access_token ?? null,
                'forum_token_time' => $request->forum_token_time ?? null,
                'created_by' => $request->created_by
            ]);

            $this->attachTags($request, $student);
            return $student;
        });

        return $this->apiResponse(
            [
                'student' => StudentResource::make($student->fresh())
            ],
            'Student created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateStudentRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateStudentRequest $request, $id): JsonResponse
    {
        if (!($student = $this->studentRepo->findById($id))) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        DB::transaction(function () use ($student, $request, $id) {
            $this->studentRepo->update(
                $id,
                $request->only(['full_name', 'phone', 'status', 'updated_by'])
            );
            $this->syncTags($request, $student);
            if ($request->has('remove_tags')) {
                $student->tags()->detach();
            }
        });

        return $this->apiResponse(
            [
                'student' => StudentResource::make($student->fresh())
            ],
            'Student updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     * @throws Throwable
     */
    public function destroy($id): JsonResponse
    {
        if (!($student = $this->studentRepo->findById($id))) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        DB::transaction(function () use ($id, $student) {
            $student->tags()->sync([]);
            $this->studentRepo->delete($id);
        });
        return $this->apiResponse([], 'Student deleted successfully');
    }
}
