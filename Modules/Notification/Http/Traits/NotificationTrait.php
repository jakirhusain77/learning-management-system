<?php

namespace Modules\Notification\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;

trait NotificationTrait{
    private NotificationRepositoryInterface $NotificationRepository;
    private Excel $excel;

    public function __construct(
        NotificationRepositoryInterface $NotificationRepository,
        Excel $excel
    ) {
        $this->NotificationRepository = $NotificationRepository;
        $this->excel = $excel;
    }

    // public function export()
    // {
        
    //     return $this->excel->download(
    //         new EvaluatorCSATExport($this->EvaluatorCSATFormRepository),
    //         "evaluator_csat.csv",
    //         Excel::CSV
    //     );
    // }
}