<?php

namespace Modules\EvaluatorCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\EvaluatorCSAT\Http\Resources\EvaluatorCSATFormReasonResources;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonMapingRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

trait EvaluatorCSATTrait{
    private EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository;
    private EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository;
    private EvaluatorCSATFormReasonMapingRepositoryInterface $EvaluatorCSATFormReasonMapingRepository;

    public function __construct(
        EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository,
        EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository,
        EvaluatorCSATFormReasonMapingRepositoryInterface $EvaluatorCSATFormReasonMapingRepository
    ) {
        $this->EvaluatorCSATFormRepository = $EvaluatorCSATFormRepository;
        $this->EvaluatorCSATFormReasonRepository = $EvaluatorCSATFormReasonRepository;
        $this->EvaluatorCSATFormReasonMapingRepository = $EvaluatorCSATFormReasonMapingRepository;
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