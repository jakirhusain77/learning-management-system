<?php

namespace Modules\Student\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\AssignmentTag\Entities\Tag;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Http\Requests\StoreStudentInternalNotesRequest;
use Modules\Student\Http\Requests\StoreStudentRequest;
use Modules\Student\Http\Requests\UpdateStudentInternalNotesRequest;
use Modules\Student\Http\Requests\UpdateStudentRequest;
use Modules\Student\Http\Resources\StudentCustomSearchResource;
use Modules\Student\Http\Resources\StudentIndexResource;
use Modules\Student\Http\Resources\StudentInternalNotesResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Repositories\Interfaces\InternalNotesHistoryRepositoryInterface;
use Modules\Student\Repositories\Interfaces\StudentInternalNotesRepositoryInterface;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Throwable;

class StudentController extends Controller
{
    protected StudentRepositoryInterface $studentRepo;
    protected TagRepositoryInterface $tagRepo;

    public function __construct(
        StudentRepositoryInterface $studentRepo,
        TagRepositoryInterface $tagRepo,
        StudentInternalNotesRepositoryInterface $stuNoteRepo,
        InternalNotesHistoryRepositoryInterface $intNoHisRepo
    ) {
        $this->studentRepo = $studentRepo;
        $this->stuNoteRepo = $stuNoteRepo;
        $this->intNoHisRepo = $intNoHisRepo;
        $this->tagRepo = $tagRepo;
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

    /**
     * @param $request
     * @param $student
     * @return void
     */
    private function attachTags($request, $student): void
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

    /**
     * @param $request
     * @param $student
     * @return void
     */
    private function syncTags($request, $student): void
    {
        if ($request->has('tags')) {
            $tagIds = collect([]);
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $tagIds->push($newTag->id);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds->push($tag->id);
                }
            }
            $student->tags()->sync($tagIds->all());
        }
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function fetchInternalNotes($id): AnonymousResourceCollection
    {
        return StudentInternalNotesResource::collection(
            $this->stuNoteRepo->getInternalNotes($id)
        );
    }

    /**
     * @param StoreStudentInternalNotesRequest $request
     * @return JsonResponse
     */
    public function storeInternalNotes(
        StoreStudentInternalNotesRequest $request,
        $student_id = ''
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id]);
        $student = $this->stuNoteRepo->create([
            'notes' => $request->notes,
            'student_id' => $student_id,
            'created_by' => $request->created_by
        ]);

        return $this->apiResponse(
            [
                'student' => StudentInternalNotesResource::make(
                    $this->stuNoteRepo->findById($student->id)
                )
            ],
            'Student Internal Notes created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateStudentInternalNotesRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function updateInternalNotes(
        UpdateStudentInternalNotesRequest $request,
        $id
    ): JsonResponse {
        if (!($fetch = $this->stuNoteRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Internal Note Not Found',
                'error',
                404
            );
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        $notes = DB::transaction(function () use ($request, $fetch, $id) {
            $this->stuNoteRepo->delete($id);
            $this->intNoHisRepo->create([
                'student_id' => $fetch->student_id,
                'internal_note_id' =>
                    $fetch->history_tab_id == null
                        ? $fetch->id
                        : $fetch->history_tab_id,
                'notes' => $fetch->notes,
                'created_by' => $fetch->created_by
            ]);
            $updated_note = $this->stuNoteRepo->create([
                'student_id' => $fetch->student_id,
                'history_tab_id' =>
                    $fetch->history_tab_id == null
                        ? $fetch->id
                        : $fetch->history_tab_id,
                'notes' => $request->notes,
                'is_edited' => '1',
                'created_by' => $fetch->created_by,
                'updated_by' => $request->updated_by
            ]);
            return $updated_note->id;
        });

        return $this->apiResponse(
            [
                'notes' => StudentInternalNotesResource::make(
                    $this->stuNoteRepo->findById($notes)
                )
            ],
            'Internal Note Updated Successfully'
        );
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function destroyInternalNotes($id): JsonResponse
    {
        if (!($fetch = $this->stuNoteRepo->findById($id))) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        $notes = DB::transaction(function () use ($fetch, $id) {
            $this->stuNoteRepo->delete($id);
            $this->intNoHisRepo->create([
                'student_id' => $fetch->student_id,
                'internal_note_id' => $fetch->id,
                'notes' => $fetch->notes,
                'status' => '0',
                'created_by' => $fetch->created_by
            ]);
        });
        return $this->apiResponse([], 'Internal Notes deleted successfully');
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function fetchStudentProfile($id): JsonResponse
    {
        $fecth = $this->studentRepo->findById($id);
        return $this->apiResponse(
            $fecth,
            'Profile successfully loaded',
            'Success',
            200
        );
    }
}
