<?php 

namespace Modules\NPS\Http\Traits;

use DB;
use Illuminate\Http\JsonResponse;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

trait NPSTrait{

    /**
     * @return JsonResponse
     */
    public function graph_index(): JsonResponse
    {
        $allData = [];
        $val = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = NPSForm::get();

        // generating allData array
        for($i=0;$i<=10;$i++){
            for($j=0;$j<count($data);$j++){
                if($data[$j]->rating == $i){
                    $val = $val + 1;

                    if($data[$j]->rating < 7){
                        $detractor += 1;
                    }
                    if($data[$j]->rating > 6 && $data[$j]->rating < 9){
                        $passive += 1;
                    }
                    if($data[$j]->rating > 8 && $data[$j]->rating < 11){
                        $promoter += 1;
                    }
                }
            }
            array_push($allData, [$i, $val]);
            $val = 0;
        }

        // Calculation
        $no_of_response = count($data); // total no. of responses
        $promoterPer = ($promoter / $no_of_response) * 100; // promoter percentage
        $detractorPer = ($detractor / $no_of_response) * 100; // detractor percentage
        $passivePer = ($passive / $no_of_response) * 100; // passive percentage
        $nps = $promoterPer - $detractorPer; // total nps
        $submittedPer = ($no_of_response / 50) * 100; // Submitted NPS percentage

        return $this->apiResponse([
            'allData'           => $allData,
            'countDetractor'    => $detractor."(".$detractorPer."%)",
            'countPassive'      => $passive."(".$passivePer."%)",
            'countPro'          => $promoter."(".$promoterPer."%)",
            'nps'               => $nps,
            'responseCode'      => 1,
            'totalEligible'     => 0,
            'totalSubmitted'    => $no_of_response."(".$submittedPer."%)"
        ]);
    }
}