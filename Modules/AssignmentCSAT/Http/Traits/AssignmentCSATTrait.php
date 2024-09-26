<?php

namespace Modules\AssignmentCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Exports\AssignmentCSATExport;
use Modules\AssignmentCSAT\Http\Requests\CheckEligibleForCSATRequest;
use Modules\AssignmentCSAT\Http\Resources\AssignmentCSATFormReasonsResources;
use Modules\AssignmentCSAT\Jobs\AssignmentCSATCSVDownload;
use Modules\AssignmentCSAT\Jobs\AssignmentCSATCSVExportStartedJob;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsMappingRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;

trait AssignmentCSATTrait
{
    private AssignmentCSATFormRepositoryInterface $assignmentCSATFormRepo;
    private AssignmentCSATFormReasonsRepositoryInterface $assignmentCSATFormReasonsRepo;
    private AssignmentCSATFormReasonsMappingRepositoryInterface $assignmentCSATFormReasonsMappingRepo;
    private Excel $excel;



    public function __construct(
        AssignmentCSATFormRepositoryInterface $assignmentCSATFormRepo,
        AssignmentCSATFormReasonsRepositoryInterface $assignmentCSATFormReasonsRepo,
        AssignmentCSATFormReasonsMappingRepositoryInterface $assignmentCSATFormReasonsMappingRepo,
        Excel $excel
    ) {
        $this->assignmentCSATFormRepo = $assignmentCSATFormRepo;
        $this->assignmentCSATFormReasonsRepo = $assignmentCSATFormReasonsRepo;
        $this->assignmentCSATFormReasonsMappingRepo = $assignmentCSATFormReasonsMappingRepo;
        $this->excel = $excel;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->assignmentCSATFormRepo->allWithSearchWithOutPaginationCount();

        $response = [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];

        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }

            $totalAfterCursor = $this->assignmentCSATFormRepo->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            $response = [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];

            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->assignmentCSATFormRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                $response = [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }
        }
        
        return $response;
    }

    /**
     * Display a listing of the resource.
     * @param $rating
     * @return mixed
     */
    public function getCSATQuestionsAccordingToRating($rating): mixed
    {
        if ($rating >= 4) {
            $question = AssignmentCSATFormReasonsResources::make(
                $this->assignmentCSATFormReasonsRepo->findById(14)
            );
        }

        if ($rating == 3) {
            $question = AssignmentCSATFormReasonsResources::make(
                $this->assignmentCSATFormReasonsRepo->findById(8)
            );
        }

        if ($rating < 3) {
            $question = AssignmentCSATFormReasonsResources::make(
                $this->assignmentCSATFormReasonsRepo->findById(1)
            );
        }

        return $question;
    }

    /**
     * @param StudentAssignment $studentAssignment
     * @return JsonResponse
     */
    public function getAssignmentCSATFormReason(
        StudentAssignment $studentAssignment
    ): JsonResponse {
        $questionAsName = 'question as name';
        return response()->json([
            'status' => 'success',
            'topic' => $studentAssignment->load(['assignment.topic'])
                ->assignment->topic->title,
            'lowRateOptions' => [
                'question' => 'What was the issue with the assignment?',
                'options' => AssignmentCSATFormReasons::query()
                    ->where(
                        'question',
                        '=',
                        'What was the issue with the assignment?'
                    )
                    ->first()
                    ?->children()
                    ->get(['id', $questionAsName])
            ],
            'midRateOptions' => [
                'question' =>
                    'What would it take for us to make this into a Very Satisfied?',
                'options' => AssignmentCSATFormReasons::query()
                    ->where(
                        'question',
                        '=',
                        'What would it take for us to make this into a Very Satisfied?'
                    )
                    ->first()
                    ?->children()
                    ->get(['id', $questionAsName])
            ],
            'highRateOptions' => [
                'question' =>
                    'What did you like in particular about the assignment?',
                'options' => AssignmentCSATFormReasons::query()
                    ->where(
                        'question',
                        '=',
                        'What did you like in particular about the assignment?'
                    )
                    ->first()
                    ?->children()
                    ->get(['id', $questionAsName])
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function graphIndex(): JsonResponse
    {
        $allData[] = [
            'number',
            'Count',
            '{role: "annotation"}',
            '{role: "style"}'
        ];
        $val = 0;
        $total = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->assignmentCSATFormRepo->graphSearch();

        // generating allData array
        for ($i = 1; $i <= 5; $i++) {
            for ($j = 0; $j < count($data); $j++) {
                if ($data[$j]->rating == $i) {
                    $val = $val + 1;
                    $total += $data[$j]->rating;

                    if ($data[$j]->rating < 3) {
                        $detractor += 1;
                    }
                    if ($data[$j]->rating == 3) {
                        $passive += 1;
                    }
                    if ($data[$j]->rating > 3) {
                        $promoter += 1;
                    }
                }
            }
            if ($i == 1) {
                $color = 'color:#ef7a88';
            }
            if ($i == 2) {
                $color = 'color:#ef7a88';
            }
            if ($i == 3) {
                $color = 'color:#efd47b';
            }
            if ($i == 4) {
                $color = 'color:#78e3a4';
            }
            if ($i == 5) {
                $color = 'color:#78e3a4';
            }

            array_push($allData, [$i, $val, "$val", $color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $totalSubmitted = count($data); // total no. of responses
        $csat = $totalSubmitted
            ? number_format(($promoter / $totalSubmitted) * 100, 2)
            : 0;
        $countPro = $totalSubmitted
            ? number_format(($promoter / $totalSubmitted) * 100)
            : 0; // promoter percentage
        $countDetractor = $totalSubmitted
            ? ($detractor / $totalSubmitted) * 100
            : 0; // detractor percentage
        $countPassive = $totalSubmitted
            ? ($passive / $totalSubmitted) * 100
            : 0; // passive percentage
        $avgRating = $totalSubmitted
            ? number_format($total / $totalSubmitted, 2)
            : 0;

        return $this->apiResponse([
            'totalEligible' => $totalSubmitted ? $totalSubmitted : 0,
            'totalSubmitted' => $totalSubmitted,
            'countPro' => $promoter . '(' . number_format($countPro, 2) . '%)',
            'countPassive' =>
                $passive . '(' . number_format($countPassive, 2) . '%)',
            'countDetractor' =>
                $detractor . '(' . number_format($countDetractor, 2) . '%)',
            'csat' => number_format($csat, 2),
            'allData' => $allData,
            'avgRating' => number_format($avgRating, 2),
            'responseCode' => 1
        ]);
    }

    public function export()
    {
        $filename =
            'assignment-csat' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Assignment CSAT';
        $data['subject1'] = 'Assignment CSAT CSV Export Started';
        $data['subject2'] = 'Assignment CSAT CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/assignments/{$filename}"
        );

        $this->excel
            ->queue(
                new AssignmentCSATExport(),
                "exports/tmp/assignments/{$filename}",
                's3'
            )
            ->chain([new AssignmentCSATCSVDownload(request()?->user(), $data)]);
        return apiResponse(
            '',
            'Assignment CSAT Csv file exporting started',
            'success'
        );
    }

    /**
     * @param CheckEligibleForCSATRequest $request
     * @return JsonResponse
     */
    public function checkAvailable(
        CheckEligibleForCSATRequest $request
    ): JsonResponse {
        $countEnroll = $this->assignmentCSATFormRepo->checkIfDuplicate(
            $request->student_id,
            $request->assignment_id,
            $request->enrollment_id
        );

        if ($countEnroll) {
            return $this->apiResponse([], 'Already Submitted', statusCode: 200);
        } else {
            return $this->apiResponse(
                [],
                'Elligable for Submission',
                statusCode: 201
            );
        }
    }
}
