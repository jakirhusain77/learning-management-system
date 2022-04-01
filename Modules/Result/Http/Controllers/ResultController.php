<?php

namespace Modules\Result\Http\Controllers;

use App\Http\Controllers\Controller;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Maatwebsite\Excel\Excel;
use Modules\Result\Exports\ResultExport;
use Modules\Result\Http\Requests\StoreResultRequest;
use Modules\Result\Http\Requests\UpdateResultRequest;
use Modules\Result\Http\Resources\ResultResource;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Throwable;

class ResultController extends Controller
{
    private ResultRepositoryInterface $resultRepo;
    private ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo;
    private Excel $excel;

    public function __construct(
        ResultRepositoryInterface $resultRepo,
        ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo,
        Excel $excel
    ) {
        $this->resultRepo = $resultRepo;
        $this->resultExerciseScoreRepo = $resultExerciseScoreRepo;
        $this->excel = $excel;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return ResultResource::collection($this->resultRepo->allWithSearch());
    }

    /**
     * @param StoreResultRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreResultRequest $request): JsonResponse
    {
        $file = $request->file('submitted_file');

        // Generate a file name with extension
        $fileName =
            'file_' .
            auth()->user()->id .
            time() .
            '.' .
            $file->getClientOriginalExtension();

        // Save the file
        $path = $file->storeAs('assignments/files', $fileName);
        $result = DB::transaction(function () use ($path, $request) {
            $result = $this->resultRepo->create([
                'student_id' => $request['student_id'],
                'assignment_id' => $request['assignment_id'],
                'plagiarism_result' => $request['plagiarism_result'] ?? null,
                'submitted_date' => today()->format('Y-m-d'),
                'plagiarism_result_file' =>
                    $request['plagiarism_result_file'] ?? null,
                'submitted_file' => $path
            ]);
            for (
                $i = 0;
                $i < $result->student_assignment->number_of_exercises;
                $i++
            ) {
                $this->resultExerciseScoreRepo->create([
                    'result_id' => $result->id,
                    'obtain_marks' => 0,
                    'serial_number' => $i + 1
                ]);
            }

            return $result;
        });
        return $this->apiResponse(
            [
                'result' => ResultResource::make(
                    $this->resultRepo->findById($result->id)
                )
            ],
            'Result created successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateResultRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateResultRequest $request, $id): JsonResponse
    {
        if (!$this->resultRepo->findById($id)) {
            return $this->apiResponse([], 'Result Not Found', 'error', 404);
        }
        if ($request->file('feedback_file')) {
            $file = $request->file('feedback_file');

            // Generate a file name with extension
            $fileName =
                'file_' .
                auth()->user()->id .
                time() .
                '.' .
                $file->getClientOriginalExtension();

            // Save the file
            $originalFileName = $file->getClientOriginalName();
            $path = $file->storeAs('result/feedback/files', $fileName);
        }

        $this->resultRepo->update($id, [
            'feedback_file' => $path ?? null,
            'feedback_file_original_name' => $originalFileName ?? null,
            'waive_marks' => $request['waive_marks'] ? 3 : null
        ]);

        if ($request->has('scores') && !is_null($request['scores'][0])) {
            foreach ($request['scores'] as $score) {
                $this->resultExerciseScoreRepo->updateScore(
                    $id,
                    $score['serial_number'],
                    $score['obtain_marks']
                );
            }
        }
        return $this->apiResponse(
            [
                'result' => ResultResource::make(
                    $this->resultRepo->findById($id)
                )
            ],
            'Result updated successfully'
        );
    }

    public function export()
    {
        return $this->excel->download(
            new ResultExport($this->resultRepo),
            'results.csv',
            Excel::CSV
        );
    }
}
