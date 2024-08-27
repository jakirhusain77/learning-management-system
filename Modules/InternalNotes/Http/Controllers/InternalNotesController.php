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
    protected StudentInternalNotesRepositoryInterface $studentInternalNoteRepo;
    protected InternalNotesHistoryRepositoryInterface $intarnalNotesHistoryRepo;

    public function __construct(
        StudentInternalNotesRepositoryInterface $studentInternalNoteRepo,
        InternalNotesHistoryRepositoryInterface $intarnalNotesHistoryRepo
    ) {
        $this->studentInternalNoteRepo = $studentInternalNoteRepo;
        $this->intarnalNotesHistoryRepo = $intarnalNotesHistoryRepo;
    }

    /**
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function show($id): AnonymousResourceCollection
    {
        return StudentInternalNotesResource::collection(
            $this->studentInternalNoteRepo->getInternalNotes($id)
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
        $student = $this->studentInternalNoteRepo->create([
            'notes' => $request->notes,
            'student_id' => $request->student_id,
            'created_by' => $request->created_by,
            'updated_at' => null
        ]);

        return $this->apiResponse(
            [
                'notes' => StudentInternalNotesResource::make(
                    $this->studentInternalNoteRepo->findById($student->id)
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
        if (!($internalNotes = $this->studentInternalNoteRepo->findById($id))) {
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
            $this->intarnalNotesHistoryRepo->create([
                'student_id' => $internalNotes->student_id,
                'internal_note_id' =>
                    $internalNotes->history_tab_id == null
                        ? $internalNotes->id
                        : $internalNotes->history_tab_id,
                'notes' => $internalNotes->notes,
                'created_by' => $internalNotes->created_by
            ]);
            $updated_note = $this->studentInternalNoteRepo->update($id,[
                'history_tab_id' =>
                    $internalNotes->history_tab_id == null
                        ? $internalNotes->id
                        : $internalNotes->history_tab_id,
                'notes' => $request->notes,
                'is_edited' => '1',                
                'updated_by' => $request->updated_by,
            ]);
            return $updated_note;
        });

        return $this->apiResponse(
            [
                'notes' => StudentInternalNotesResource::make(
                    $this->studentInternalNoteRepo->findById($id)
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
        if (!($internalNotes = $this->studentInternalNoteRepo->findById($id))) {
            return $this->apiResponse([], 'Student Not Found', 'error', 404);
        }
        $notes = DB::transaction(function () use ($internalNotes, $id) {
            $this->studentInternalNoteRepo->delete($id);
            $this->intarnalNotesHistoryRepo->create([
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
