<?php

namespace Modules\EvaluatorCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\EvaluatorCSAT\Exports\EvaluatorCSATExport;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormReasonRepositoryInterface;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

trait EvaluatorCSATTrait{
    private EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository;
    private EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository;
    private Excel $excel;

    public function __construct(
        EvaluatorCSATFormRepositoryInterface $EvaluatorCSATFormRepository,
        EvaluatorCSATFormReasonRepositoryInterface $EvaluatorCSATFormReasonRepository,
        Excel $excel
    ) {
        $this->EvaluatorCSATFormRepository = $EvaluatorCSATFormRepository;
        $this->EvaluatorCSATFormReasonRepository = $EvaluatorCSATFormReasonRepository;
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

}