<?php

namespace Modules\Enrollment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Enrollment\Http\Requests\EnrollmentCsvImportRequest;
use Modules\Enrollment\Http\Resources\EnrollmentCSVReportResource;
use Modules\Enrollment\Imports\EnrollmentImport;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentCSVReportRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;

trait EnrollmentCSVReportTrait
{
    private EnrollmentCSVReportRepositoryInterface $enrollmentRepo;
    private EnrollmentRepositoryInterface $enrollmentRepoMain;
    private StudentController $studentController;
    private StudentRepositoryInterface $studentRepository;


    public function __construct(
        EnrollmentCSVReportRepositoryInterface $enrollmentRepo,
        EnrollmentRepositoryInterface $enrollmentRepoMain,
        StudentController $studentController,
        StudentRepositoryInterface $studentRepository,
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
        $this->enrollmentRepoMain = $enrollmentRepoMain;
        $this->studentController = $studentController;
        $this->studentRepository = $studentRepository;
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

    
    /**
     * @param EnrollmentCsvImportRequest $request
     * @return JsonResponse
     */
    public function enrollment_csv_store(
        EnrollmentCsvImportRequest $request
    ): JsonResponse {
        $import = new EnrollmentImport(
            auth()->user()->id,
            $this->studentRepository,
            $this->enrollmentRepoMain,
            $this->studentController
        );
        try {
            $import->import($request->file('file'));
        } catch (ValidationException $e) {
            return $e->failures();
        }

        return $this->apiResponse('', 'Enrollments created by import file');
    }
}
