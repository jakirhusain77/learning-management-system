<?php

namespace Modules\LawSikho\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\AssignmentTag\Repositories\Interfaces\TagRepositoryInterface;
use Modules\LawSikho\Http\Traits\CourseBatchTrait;
use Modules\LawSikho\Http\Traits\CourseTrait;
use Modules\LawSikho\Http\Traits\EnrollmentTrait;
use Modules\LawSikho\Http\Traits\FileTrait;
use Modules\LawSikho\Http\Traits\StudentTrait;
use Modules\LawSikho\Repositories\Interfaces\LawSikhoRepositoryInterface;
use Modules\LawSikho\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\Student\Entities\Student;

class LawSikhoController extends Controller
{
    use StudentTrait, CourseTrait, EnrollmentTrait, FileTrait, CourseBatchTrait;

    public function __construct(
        protected LawSikhoRepositoryInterface $lawsikhoRepo,
        protected StudentRepositoryInterface  $studentRepo,
        protected TagRepositoryInterface      $tagRepo
    )
    {
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function getStudentLmsId(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $student = Student::query()
            ->select(['email', 'lms_id'])
            ->where('email', $request->input('email'))
            ->first();

        return response()->json($student?->lms_id ?? null);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function updateStudentLmsId(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'lms_id' => 'required|integer'
        ]);

        $student = Student::query()
            ->where('email', $request->input('email'))
            ->update(['lms_id' => $request->input('lms_id')]);

        return response()->json($student === 1 ? 1 : 0);
    }
}
