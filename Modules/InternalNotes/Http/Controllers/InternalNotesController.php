<?php

namespace Modules\InternalNotes\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\InternalNotes\Http\Requests\StoreStudentInternalNotesRequest;
use Modules\InternalNotes\Http\Requests\UpdateStudentInternalNotesRequest;
use Modules\InternalNotes\Http\Resources\StudentInternalNotesResource;
use Modules\InternalNotes\Repositories\Interfaces\InternalNotesHistoryRepositoryInterface;
use Modules\InternalNotes\Repositories\Interfaces\StudentInternalNotesRepositoryInterface;

class InternalNotesController extends Controller
{
    protected StudentInternalNotesRepositoryInterface $stuNoteRepo;
    protected InternalNotesHistoryRepositoryInterface $intNoHisRepo;

    public function __construct(
        StudentInternalNotesRepositoryInterface $stuNoteRepo,
        InternalNotesHistoryRepositoryInterface $intNoHisRepo
    ) {
        $this->stuNoteRepo = $stuNoteRepo;
        $this->intNoHisRepo = $intNoHisRepo;
    }

    /**
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function show($id): AnonymousResourceCollection
    {
        return StudentInternalNotesResource::collection(
            $this->stuNoteRepo->getInternalNotes($id)
        );
    }

    /**
     * @param StoreStudentInternalNotesRequest $request
     * @return JsonResponse
     */
    public function store(
        StoreStudentInternalNotesRequest $request
    ): JsonResponse {
        $request->request->add(['created_by' => auth()->user()->id]);
        $student = $this->stuNoteRepo->create([
            'notes' => $request->notes,
            'student_id' => $request->student_id,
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
     * @throws \Throwable
     */
    public function update(
        UpdateStudentInternalNotesRequest $request,
        $id
    ): JsonResponse {
        if (!($internalNotes = $this->stuNoteRepo->findById($id))) {
            return $this->apiResponse(
                [],
                'Internal Note Not Found',
                'error',
                404
            );
        }
        $request->request->add(['updated_by' => auth()->user()->id]);

        $notes = DB::transaction(function () use (
            $request,
            $internalNotes,
            $id
        ) {
            $this->stuNoteRepo->delete($id);
            $this->intNoHisRepo->create([
                'student_id' => $internalNotes->student_id,
                'internal_note_id' =>
                    $internalNotes->history_tab_id == null
                        ? $internalNotes->id
                        : $internalNotes->history_tab_id,
                'notes' => $internalNotes->notes,
                'created_by' => $internalNotes->created_by
            ]);
            $updated_note = $this->stuNoteRepo->create([
                'student_id' => $internalNotes->student_id,
                'history_tab_id' =>
                    $internalNotes->history_tab_id == null
                        ? $internalNotes->id
                        : $internalNotes->history_tab_id,
                'notes' => $request->notes,
                'is_edited' => '1',
                'created_by' => $internalNotes->created_by,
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
     * @throws \Throwable
     */
    public function destroy($id): JsonResponse
    {
        if (!($internalNotes = $this->stuNoteRepo->findById($id))) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        $notes = DB::transaction(function () use ($internalNotes, $id) {
            $this->stuNoteRepo->delete($id);
            $this->intNoHisRepo->create([
                'student_id' => $internalNotes->student_id,
                'internal_note_id' => $internalNotes->id,
                'notes' => $internalNotes->notes,
                'status' => '0',
                'created_by' => $internalNotes->created_by
            ]);
        });
        return $this->apiResponse([], 'Internal Notes deleted successfully');
    }
}
