<?php

namespace Modules\ClassCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Modules\ClassCSAT\Exports\ClassCSATExport;
use Modules\ClassCSAT\Http\Resources\ClassCSATFormReasonResource;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormReasonRepositoryInterface;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormRepositoryInterface;

trait ClassCSATTrait{
    private ClassCSATFormRepositoryInterface $ClassCSATFormRepository;
    private ClassCSATFormReasonRepositoryInterface $ClassCSATFormReasonRepository;
    private Excel $excel;

    public function __construct(
        ClassCSATFormRepositoryInterface $ClassCSATFormRepository,
        ClassCSATFormReasonRepositoryInterface $ClassCSATFormReasonRepository,
        Excel $excel
    ) {
        $this->ClassCSATFormRepository = $ClassCSATFormRepository;
        $this->ClassCSATFormReasonRepository = $ClassCSATFormReasonRepository;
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
            $question = ClassCSATFormReasonResource::make($this->ClassCSATFormReasonRepository->findById(26));
        }
        
        if($rating == 3){
            $question = ClassCSATFormReasonResource::make($this->ClassCSATFormReasonRepository->findById(12));
        }

        if($rating < 3){
            $question = ClassCSATFormReasonResource::make($this->ClassCSATFormReasonRepository->findById(1));
        }
        
        return $question;
    }



    /**
     * @return JsonResponse
     */
    public function graph_index(): JsonResponse
    {
        $allData[] = ['number','Count','{role: "style"}'];
        $val = 0;
        $total = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->ClassCSATFormRepository->graphSearch();

        // generating allData array
        for ($i = 1; $i <= 10; $i++) {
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
            if($i==1){
                $color = "color:#fa586c";
            }
            if($i==2){
                $color = "color:#f9909f";
            }
            if($i==1){
                $color = "color:#fbcb69";
            }
            if($i==1){
                $color = "color:#76d4a2";
            }
            if($i==1){
                $color = "color:#12b95c";
            }
            
            array_push($allData, [$i, $val,$color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $totalSubmitted = count($data); // total no. of responses
        $csat = $totalSubmitted ? number_format(($promoter / $totalSubmitted) * 100, 2) : 0;
        $countPro = $totalSubmitted ? number_format(($promoter / $totalSubmitted) * 100): 0; // promoter percentage
        $countDetractor = $totalSubmitted ? ($detractor / $totalSubmitted) * 100 : 0; // detractor percentage
        $countPassive = $totalSubmitted ? ($passive / $totalSubmitted) * 100 : 0; // passive percentage
        $avgRating =  ($totalSubmitted) ? number_format(($total / $totalSubmitted),2) : 0;


        return $this->apiResponse([
            'totalEligible' => $totalSubmitted ? $totalSubmitted : 0,
            'totalSubmitted' => $totalSubmitted,
            'countPro' => $promoter."(".$countPro."%)",
            'countPassive' => $passive."(".$countPassive."%)",
            'countDetractor' => $detractor."(".$countDetractor."%)",
            'csat' => ($csat),
            'allData' => $allData,
            'avgRating' => $avgRating,
            'responseCode' => 1
        ]);
    }

   /**
     * @param Request $request
     * @return JsonResponse
     */
    public function checkAvailable(Request $request):JsonResponse
    {
        Validator::make($request->all(), [
            'class_date_relation_id' => ['required',"exists:class_occurrance_date,id"],
            'student_id' => ['required',"exists:students,id"]
        ])->validate();
        
        $countEnroll = $this->ClassCSATFormRepository->checkIfDuplicate(
            $request->student_id,
            $request->class_date_relation_id,
        );
        
        if($countEnroll){
            return $this->apiResponse([],'Already Submitted',statusCode: 200);
        } else {
            return $this->apiResponse([],'Elligable for Submission',statusCode:201);
        }
    }

    public function export()
    {        
        return $this->excel->download(
            new ClassCSATExport($this->ClassCSATFormRepository),
            'Class_CSAT.csv',
            Excel::CSV
          );
    }

}