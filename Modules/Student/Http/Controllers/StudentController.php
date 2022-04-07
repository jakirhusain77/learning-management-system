<?php

namespace Modules\Student\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Http\Resources\StudentCustomSearchResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

class StudentController extends Controller
{
    private StudentRepositoryInterface $studentRepo;

    public function __construct(StudentRepositoryInterface $studentRepo)
    {
        $this->studentRepo = $studentRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return StudentResource::collection($this->studentRepo->allWithSearch());
    }

    /**
     * @param StoreStudentRequest $request
     * @return JsonResponse
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        $request->request->add(['created_by' => auth()->user()->id]);
        $student = $this->studentRepo->create([
            'full_name' => $request->full_name,
            'reg_code' => $this->generateRegistrationCode(),
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
            'status' => $request->status,
            'kanboard_id' => $request->kanboard_id ?? null,
            'forum_id' => $request->forum_id ?? null,
            'forum_pass' => $request->forum_pass ?? null,
            'forum_access_token' => $request->forum_access_token ?? null,
            'forum_token_time' => $request->forum_token_time ?? null,
            'created_by' => $request->created_by
        ]);

        return $this->apiResponse(
            [
                'student' => StudentResource::make(
                    $this->studentRepo->findById($student->id)
                )
            ],
            'Student created successfully',
            statusCode: 201
        );
    }

    /**
     * @return string
     */
    public function generateRegistrationCode(): string
    {
        $lastStudent = $this->studentRepo->last(['id']);

        if ($lastStudent !== null) {
            return 'ST-WQ' . $lastStudent->id;
        }
        return 'ST-WQ-1000';
    }

    /**
     * @param UpdateStudentRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateStudentRequest $request, $id): JsonResponse
    {
        if (!$this->studentRepo->findById($id)) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        $request->request->add(['updated_by' => auth()->user()->id]);
        $this->studentRepo->update($id, [
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => $request->status,
            'updated_by' => $request->updated_by
        ]);

        return $this->apiResponse(
            [
                'student' => StudentResource::make(
                    $this->studentRepo->findById($id)
                )
            ],
            'Student updated successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        if (!$this->studentRepo->findById($id)) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        $this->studentRepo->delete($id);
        return $this->apiResponse([], 'Student deleted successfully');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function searchCustom(): AnonymousResourceCollection
    {
        return StudentCustomSearchResource::collection(
            $this->studentRepo->searchStudentsWithCustomResponse()
        );
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->studentRepo->searchStudents());
    }
}
