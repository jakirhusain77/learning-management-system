<?php

namespace Modules\Enrollment\Http\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Reader;
use Maatwebsite\Excel\Validators\ValidationException;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Modules\Enrollment\Http\Requests\EnrollmentCsvImportRequest;
use Modules\Enrollment\Http\Resources\EnrollmentCSVReportResource;
use Modules\Enrollment\Imports\EnrollmentImport;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentCSVReportRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Student\Http\Controllers\StudentController;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait EnrollmentCSVReportTrait
{
    private EnrollmentCSVReportRepositoryInterface $enrollmentCsvReportRepo;
    private EnrollmentRepositoryInterface $enrollmentRepoMain;
    private StudentController $studentController;
    private Excel $excel;
    private StudentRepositoryInterface $studentRepository;

    public function __construct(
        EnrollmentCSVReportRepositoryInterface $enrollmentCsvReportRepo,
        EnrollmentRepositoryInterface $enrollmentRepoMain,
        StudentController $studentController,
        StudentRepositoryInterface $studentRepository,
        Excel $excel
    ) {
        $this->enrollmentCsvReportRepo = $enrollmentCsvReportRepo;
        $this->enrollmentRepoMain = $enrollmentRepoMain;
        $this->studentController = $studentController;
        $this->studentRepository = $studentRepository;
        $this->excel = $excel;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function enrollment_csv_report(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return EnrollmentCSVReportResource::collection(
            $this->enrollmentCsvReportRepo->allWithSearch(
                ['*'],
                ['user'],
                request()?->has('rows') ? request('rows') : 15
            )
        )->additional([
            'meta' => [
                'total' => $this->enrollmentCsvReportRepo->allWithTotalSearch(),
                'total_completed' => 0, // $this->courseRepo->total_course(),
                'total_mcq_confirmation' => 0, // $this->courseRepo->total_active(),
                'total_certified' => 0, // $this->courseRepo->total_deactive(),
                'total_incompleted' => 0, // $this->courseRepo->total_deactive(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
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

            $user = auth()->user();
            $file = $request->file('file');
            $fileName =
                $user->first_name .
                '_' .
                rand(10000, 50000) .
                '_' .
                time() .
                '.' .
                $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs(
                'uploads/enrollment_csv_report/',
                $fileName,
                'public'
            );

            $full_path = asset(
                'storage/uploads/enrollment_csv_report/' . $fileName
            );

            $import = EnrollmentCSVReport::create([
                'user_id' => $user->id,
                'file_name' => $full_path,
                'IP' => $_SERVER['REMOTE_ADDR']
            ]);

            // $file_import = $import->addMediaFromRequest('file')
            //         ->usingFileName($import['file_name'])
            //         ->toMediaCollection('enrollment_csv_report');
        } catch (ValidationException $e) {
            return $e->failures();
        }

        return $this->apiResponse('', 'Enrollments created by import file');
    }

    public function enrollment_csv_report_export(
        EnrollmentCSVReport $enrollment_csv_report
    ) {
        // return $enrollment_csv_report;
        // return $request->all();
        // $m = EnrollmentCSVReport::find(10);
        return $enrollment_csv_report->getFirstMedia('enrollment_csv_report');
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->enrollmentCsvReportRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->enrollmentCsvReportRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->enrollmentCsvReportRepo->allWithSearchCountWithPreviousPageCursor(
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
}
