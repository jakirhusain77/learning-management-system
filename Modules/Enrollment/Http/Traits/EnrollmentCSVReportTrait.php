<?php

namespace Modules\Enrollment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Enrollment\Http\Resources\EnrollmentCSVReportResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentCSVReportRepositoryInterface;

trait EnrollmentCSVReportTrait
{
    private EnrollmentCSVReportRepositoryInterface $enrollmentRepo;

    public function __construct(
        EnrollmentCSVReportRepositoryInterface $enrollmentRepo,
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function enrollment_csv_report(): AnonymousResourceCollection
    {
        return EnrollmentCSVReportResource::collection(
            $this->enrollmentRepo->allWithSearch()
        );
    }
}
