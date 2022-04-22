<?php

namespace Modules\EvaluatorCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\EvaluatorCSAT\Exports\EvaluatorCSATExport;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\EvaluatorCSAT\Http\Resources\EvaluatorCSATFormReasonResources;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonMapingRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

trait EvaluatorCSATTrait{
    private EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository;
    private EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository;
    private Excel $excel;
    private EvaluatorCSATFormReasonMapingRepositoryInterface $EvaluatorCSATFormReasonMapingRepository;

    public function __construct(
        EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository,
        EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository,
        EvaluatorCSATFormReasonMapingRepositoryInterface $EvaluatorCSATFormReasonMapingRepository,
        Excel $excel
    ) {
        $this->EvaluatorCSATFormRepository = $EvaluatorCSATFormRepository;
        $this->EvaluatorCSATFormReasonRepository = $EvaluatorCSATFormReasonRepository;
        $this->EvaluatorCSATFormReasonMapingRepository = $EvaluatorCSATFormReasonMapingRepository;
        $this->excel = $excel;
    }

    public function export()
    {
        $file_name = 'enrollments.csv';
        $export = [
            'file_name' => $file_name,
            'data' => $this->excel->download(
                new EvaluatorCSATExport($this->EvaluatorCSATFormRepository),
                $file_name,
                Excel::CSV
            )
        ];
        return $export;
    }
    

    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getCSATFormReason(): mixed
    {
        $res = [];
        $reasons = $this->EvaluatorCSATFormReasonRepository->questions();
        foreach($reasons as $val){
            if($val->parent_id == null){
                $res[] = [
                    'id' => $val->id,
                    'question' => $val->question,
                    'child' => []
                ];
            }
        }
        foreach($reasons as $val2){
            if($val2->parent_id != null){
                $arr = [
                    'id' => $val2->id,
                    'question' => $val2->question,
                    'parent_id'=>$val2->parent_id
                ];

                array_push($res[0]['child'],$arr);
            }
        }
        return $res;
    }
}