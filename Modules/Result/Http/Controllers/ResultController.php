<?php

namespace Modules\Result\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Result\Http\Requests\StoreResultRequest;
use Modules\Result\Http\Resources\ResultResource;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;

class ResultController extends Controller
{
    private ResultRepositoryInterface $resultRepo;

    public function __construct(ResultRepositoryInterface $resultRepo)
    {
        $this->resultRepo = $resultRepo;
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
        $result = $this->resultRepo->create([
            'student_id' => $request['student_id'],
            'assignment_id' => $request['assignment_id'],
            'plagiarism_result' => $request['plagiarism_result'] ?? null,
            'plagiarism_result_file' =>
                $request['plagiarism_result_file'] ?? null,
            'submitted_file' => $request['submitted_file']
        ]);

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

    public function update(Request $request, $id)
    {
        //
    }
}
