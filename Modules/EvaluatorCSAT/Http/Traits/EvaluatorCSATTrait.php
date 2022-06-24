<?php

namespace Modules\EvaluatorCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\EvaluatorCSAT\Exports\EvaluatorCSATExport;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\AssignmentCSAT\Http\Requests\StoreAssignmentCSATRequest;
use Modules\EvaluatorCSAT\Http\Requests\CheckCSATEligibilityRequest;
use Modules\EvaluatorCSAT\Http\Resources\EvaluatorCSATFormReasonResource;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonMapingRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

trait EvaluatorCSATTrait
{
    private EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository;
    private EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository;
    private Excel $excel;
    private EvaluatorCSATFormReasonMapingRepositoryInterface $EvaluatorCSATFormReasonMapingRepository;

    public function __construct(
        EvaluatorCSATFormRepositoryInterface             $EvaluatorCSATFormRepository,
        EvaluatorCSATFormReasonRepositoryInterface       $EvaluatorCSATFormReasonRepository,
        EvaluatorCSATFormReasonMapingRepositoryInterface $EvaluatorCSATFormReasonMapingRepository,
        Excel                                            $excel
    )
    {
        $this->EvaluatorCSATFormRepository = $EvaluatorCSATFormRepository;
        $this->EvaluatorCSATFormReasonRepository = $EvaluatorCSATFormReasonRepository;
        $this->EvaluatorCSATFormReasonMapingRepository = $EvaluatorCSATFormReasonMapingRepository;
        $this->excel = $excel;
    }



      /**
     * Display a listing of the resource.
     * @param $rating
     * @return mixed
     */
    public function getCSATQuestionsAccordingToRating($rating): mixed
    {
        if($rating >= 4){
            $question = EvaluatorCSATFormReasonResource::make($this->EvaluatorCSATFormReasonRepository->findById(17));
        }
        
        if($rating == 3){
            $question = EvaluatorCSATFormReasonResource::make($this->EvaluatorCSATFormReasonRepository->findById(12));
        }

        if($rating < 3){
            $question = EvaluatorCSATFormReasonResource::make($this->EvaluatorCSATFormReasonRepository->findById(1));
        }
        
        return $question;
    }


    public function export()
    {

        return $this->excel->download(
            new EvaluatorCSATExport($this->EvaluatorCSATFormRepository),
            "evaluator_csat.csv",
            Excel::CSV
        );
    }

    /**
     * @param CheckCSATEligibilityRequest $request
     * @return JsonResponse
     */
    public function checkAvailable(CheckCSATEligibilityRequest $request): JsonResponse
    {
        $countEnroll = $this->EvaluatorCSATFormRepository->checkIfDuplicate(
            $request->student_id,
            $request->result_id
        );

        if ($countEnroll) {
            return $this->apiResponse([], 'Already Submitted', statusCode: 200);
        } else {
            return $this->apiResponse([], 'Elligable for Submission', statusCode: 201);
        }
    }


    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getCSATFormReason(): mixed
    {
        $res = [];
        $reasons = $this->EvaluatorCSATFormReasonRepository->questions();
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
        $allData[] = ['number', 'Count', '{role: "style"}'];
        $val = 0;
        $total = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->EvaluatorCSATFormRepository->graphSearch();

        // generating allData array
        for ($i = 0; $i <= 5; $i++) {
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
            if($i==0){
                $color = "color:#fa586c";
            }
            if($i==1){
                $color = "color:#f9909f";
            }
            if($i==2){
                $color = "color:#fbcb69";
            }
            if($i==3){
                $color = "color:#76d4a2";
            }
            if($i==4){
                $color = "color:#12b95c";
            }
            if($i==5){
                $color = "color:#12b95c";
            }

            array_push($allData, [$i, $val, $color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $totalSubmitted = count($data); // total no. of responses
        $csat = $totalSubmitted ? number_format(($promoter / $totalSubmitted) * 100, 2) : 0;
        $countPro = $totalSubmitted ? number_format(($promoter / $totalSubmitted) * 100) : 0; // promoter percentage
        $countDetractor = $totalSubmitted ? ($detractor / $totalSubmitted) * 100 : 0; // detractor percentage
        $countPassive = $totalSubmitted ? ($passive / $totalSubmitted) * 100 : 0; // passive percentage
        $avgRating = ($totalSubmitted) ? number_format(($total / $totalSubmitted), 2) : 0;


        return $this->apiResponse([
            'totalEligible' => $totalSubmitted ? $totalSubmitted : 0,
            'totalSubmitted' => $totalSubmitted,
            'countPro' => $promoter . "(" . number_format($countPro,2) . "%)",
            'countPassive' => $passive . "(" . number_format($countPassive,2) . "%)",
            'countDetractor' => $detractor . "(" . number_format($countDetractor,2) . "%)",
            'csat' => number_format($csat,2),
            'allData' => $allData,
            'avgRating' => number_format($avgRating,2),
            'responseCode' => 1
        ]);
    }
}
