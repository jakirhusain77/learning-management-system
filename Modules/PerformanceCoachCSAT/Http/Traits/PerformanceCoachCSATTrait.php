<?php

namespace Modules\PerformanceCoachCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\PerformanceCoachCSAT\Exports\PerformanceCoachCSATExport;
use Modules\PerformanceCoachCSAT\Http\Requests\CheckCSATEligibilityRequest;
use Modules\PerformanceCoachCSAT\Http\Resources\PerformanceCoachCSATFormReasonResource;
use Modules\PerformanceCoachCSAT\Jobs\PerformanceCoachCSATCSVDownload;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormReasonMapingRepositoryInterface;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormReasonRepositoryInterface;
use Modules\PerformanceCoachCSAT\Repositories\Interfaces\PerformanceCoachCSATFormRepositoryInterface;

trait PerformanceCoachCSATTrait
{
    private PerformanceCoachCSATFormRepositoryInterface $PerformanceCoachCSATFormRepository;
    private PerformanceCoachCSATFormReasonRepositoryInterface $PerformanceCoachCSATFormReasonRepository;
    private Excel $excel;
    private PerformanceCoachCSATFormReasonMapingRepositoryInterface $PerformanceCoachCSATFormReasonMapingRepository;

    public function __construct(
        PerformanceCoachCSATFormRepositoryInterface $PerformanceCoachCSATFormRepository,
        PerformanceCoachCSATFormReasonRepositoryInterface $PerformanceCoachCSATFormReasonRepository,
        PerformanceCoachCSATFormReasonMapingRepositoryInterface $PerformanceCoachCSATFormReasonMapingRepository,
        Excel $excel
    ) {
        $this->PerformanceCoachCSATFormRepository = $PerformanceCoachCSATFormRepository;
        $this->PerformanceCoachCSATFormReasonRepository = $PerformanceCoachCSATFormReasonRepository;
        $this->PerformanceCoachCSATFormReasonMapingRepository = $PerformanceCoachCSATFormReasonMapingRepository;
        $this->excel = $excel;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->PerformanceCoachCSATFormRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->PerformanceCoachCSATFormRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->PerformanceCoachCSATFormRepository->allWithSearchCountWithPreviousPageCursor(
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }

    /**
     * Display a listing of the resource.
     * @param $rating
     * @return mixed
     */
    public function getCSATQuestionsAccordingToRating($rating): mixed
    {
        if ($rating >= 4) {
            return PerformanceCoachCSATFormReasonResource::make(
                $this->PerformanceCoachCSATFormReasonRepository->findById(13)
            );
        }

        if ($rating == 3) {
            return PerformanceCoachCSATFormReasonResource::make(
                $this->PerformanceCoachCSATFormReasonRepository->findById(8)
            );
        }

        return PerformanceCoachCSATFormReasonResource::make(
            $this->PerformanceCoachCSATFormReasonRepository->findById(1)
        );
    }

    /**
     * @return JsonResponse
     */
    public function export(): JsonResponse
    {
        $filename =
            'performance-coach-csat-' .
            time() .
            request()?->user()->id .
            '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'PerformanceCoach CSAT';
        $data['subject1'] = 'Performance Coach CSAT CSV Export Started';
        $data['subject2'] = 'Performance Coach CSAT CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/performance-coach-csat/{$filename}"
        );

        $this->excel
            ->queue(
                new PerformanceCoachCSATExport(),
                "exports/tmp/performance-coach-csat/{$filename}",
                's3'
            )
            ->chain([
                new PerformanceCoachCSATCSVDownload(request()?->user(), $data)
            ]);
        return apiResponse(
            '',
            'Performance Coach CSAT Csv file exporting started',
            'success'
        );
    }

    /**
     * @param CheckCSATEligibilityRequest $request
     * @return JsonResponse
     */
    public function checkAvailable(
        CheckCSATEligibilityRequest $request
    ): JsonResponse {
        $countEnroll = $this->PerformanceCoachCSATFormRepository->checkIfDuplicate(
            $request->student_id,
            $request->result_id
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

    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getCSATFormReason(): mixed
    {
        $res = [];
        $reasons = $this->PerformanceCoachCSATFormReasonRepository->questions();
        foreach ($reasons as $val) {
            if ($val->parent_id == null) {
                $res[] = [
                    'id' => $val->id,
                    'question' => $val->question,
                    'child' => []
                ];
            }
        }
        foreach ($reasons as $val2) {
            if ($val2->parent_id != null) {
                $arr = [
                    'id' => $val2->id,
                    'question' => $val2->question,
                    'parent_id' => $val2->parent_id
                ];

                array_push($res[0]['child'], $arr);
            }
        }
        return $res;
    }

    /**
     * @return JsonResponse
     */
    public function graph_index(): JsonResponse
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
        $data = $this->PerformanceCoachCSATFormRepository->graphSearch();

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
}
