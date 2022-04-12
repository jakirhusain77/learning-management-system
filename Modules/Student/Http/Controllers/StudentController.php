<?php

namespace Modules\Student\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Http\Resources\StudentCustomSearchResource;
use Modules\Student\Http\Resources\StudentIndexResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\Student\Repositories\Interfaces\StudentInternalNotesRepositoryInterface;
use Modules\Student\Repositories\Interfaces\InternalNotesHistoryRepositoryInterface;
use Throwable;

class StudentController extends Controller
{
    private StudentRepositoryInterface $studentRepo;

    public function __construct(
        StudentRepositoryInterface $studentRepo,
        StudentInternalNotesRepositoryInterface $stuNoteRepo,
        InternalNotesHistoryRepositoryInterface $intNoHisRepo
    ) {
        $this->studentRepo = $studentRepo;
        $this->stuNoteRepo = $stuNoteRepo;
        $this->intNoHisRepo = $intNoHisRepo;
    }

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
     * @param StoreStudentRequest $request
     * @return JsonResponse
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

            if (!empty($request->tags)) {
                foreach ($request->tags as $tag) {
                    $student->tags()->attach($tag['id'], []);
                }
            }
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
     * @param $request
     * @return string
     */
    public function generatePassword($request): string
    {
        $password = Str::random(8);
        Mail::to($request->email)->queue(
            new StudentPasswordGeneration([
                'full_name' => $request->full_name,
                'password' => $password
            ])
        );
        return Hash::make($password);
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
            if (!empty($request->tags)) {
                $tags = collect($request->tags);
                $student->tags()->sync($tags->pluck('id')->toArray());
            }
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
