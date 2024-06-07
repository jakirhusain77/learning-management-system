<?php

namespace Modules\NPS\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Exports\NPSExport;
use Modules\NPS\Http\Resources\ListingNPSFormReasonResource;
use Modules\NPS\Http\Resources\NPSSurveyResource;
use Modules\NPS\Jobs\NPSCSVDownload;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Modules\NPS\Entities\NPSFormReasonMaping;
use Modules\NPS\Entities\NPSFormReasonMapingV2;
use Modules\NPS\Entities\NPSFormV2;
use Modules\NPS\Http\Resources\BootcampNPSResource;
use Modules\NPS\Http\Resources\LibraryNPSResource;
use Modules\NPS\Http\Resources\NPSCourseResource;
use Modules\NPS\Http\Resources\NpsOptionResource;
use Modules\NPS\Repositories\Classes\NPSBootcampRepository;
use Modules\NPS\Repositories\Interfaces\NPSBootcampRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSCourseRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSPackageRepositoryInterface;

trait NPSTrait
{
    private NPSFormRepositoryInterface $NPSFormRepository;
    private NPSFormReasonRepositoryInterface $NPSFormReasonRepository;
    private NPSFormReasonMapinRepositoryInterface $NPSFormReasonMapinRepository;
    private EnrollmentRepositoryInterface $EnrollmentRepository;
    private NPSBootcampRepositoryInterface $NPSBootcampRepository;
    private NPSPackageRepositoryInterface $NPSPackageRepository;
    private NPSCourseRepositoryInterface  $NPSCourseRepository;
    private Excel $excel;

    public function __construct(
        NPSFormRepositoryInterface $NPSFormRepository,
        NPSFormReasonRepositoryInterface $NPSFormReasonRepository,
        NPSFormReasonMapinRepositoryInterface $NPSFormReasonMapinRepository,
        EnrollmentRepositoryInterface $EnrollmentRepository,
        NPSBootcampRepositoryInterface $NPSBootcampRepository,
        NPSPackageRepositoryInterface $NPSPackageRepository,
        NPSCourseRepositoryInterface $NPSCourseRepository,
        Excel $excel
    ) {
        $this->NPSFormReasonRepository = $NPSFormReasonRepository;
        $this->EnrollmentRepository = $EnrollmentRepository;
        $this->NPSFormReasonMapinRepository = $NPSFormReasonMapinRepository;
        $this->NPSFormRepository = $NPSFormRepository;
        $this->excel = $excel;
        $this->NPSBootcampRepository = $NPSBootcampRepository;
        $this->NPSPackageRepository = $NPSPackageRepository;
        $this->NPSCourseRepository = $NPSCourseRepository;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {

        $totalRecordsCount = $this->NPSFormRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->NPSFormRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->NPSFormRepository->allWithSearchCountWithPreviousPageCursor(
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

     /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor1($rows): array
    {
        $totalRecordsCount = $this->NPSFormRepository->allWithSearchWithOutPaginationCount1();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->NPSFormRepository->allWithSearchCountWithNextPageCursor1(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->NPSFormRepository->allWithSearchCountWithPreviousPageCursor1(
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

    /**
     * @return JsonResponse
     */
    public function searchNPSReasonsWithArray(): JsonResponse
    {
        return apiResponse(
            $this->NPSFormReasonRepository->searchNPSReasonsWithArray()
        );
    }

    /**
     * @param $search
     * @return JsonResponse
     */

     public function searchNPSReasons(): JsonResponse
     {
         $optionsQuery = NPSFormReason::whereNotNull('parent_id')
             ->where('parent_id' , '!=', 0)
             ->groupBy('question');
     
         // Check if search parameter is provided
         if (!is_null(request('search'))) {
             $optionsQuery->where('question', 'LIKE', '%' . request('search') . '%');
         }
     
         // Check if questions to exclude are provided
         if (!is_null(request('exclude_questions'))) {
             $optionsQuery->whereNotIn('question', request('exclude_questions'));
         }
     
         $options = $optionsQuery->select('id', 'question')->get();
     
         return response()->json([
             'status' => 'success',
             'data' => $options,
         ]);
     }
    /**
     * @param $question
     * @return JsonResponse
     * get filtered options as object array
     */
    public function searchOptions(): JsonResponse
    {
        $data = NPSFormReason::query()
                ->when(
                    !is_null(request('question')),
                    fn (Builder $builder) => $builder->whereIn(
                        'question',
                        request('question')
                    )
                )
            ->groupBy('question')
            ->select('id', 'question')
            ->get();
        
            return response()->json([
                'status' => 'success',
                'data' => $data
            ]);           
    }

    /**
     * @param $id
     * @return JsonResponse
     * get nps survey duration for filter dropdown 
     */
    public function npsTypeFilter() : JsonResponse
    {
        $npsTypes = NPSFormV2::select('survey_type')
                            ->groupBy('survey_type')
                            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $npsTypes
        ]);
    }

    public function searchnpsTypeFilter(): JsonResponse
    {
        $data = [];
                   if(!is_null(request('search'))) {
                    $days = request('search');

                    foreach($days as $day) {
                        $data [] = [
                            'survey_type' => $day,
                        ];
                    }              
                   }

            return response()->json([
                'status' => 'success',
                'data' => $data
            ]);           
    }
     

    /**
     * @param $id
     * Display a listing of the resource.
     * @return mixed
     */
    public function getSurveyData($id): mixed
    {
        $surveyData = NPSSurveyResource::make(
            $this->EnrollmentRepository->findById($id)
        );

        if (isset($surveyData->passing_criteria)) {
            $criteria = json_decode($surveyData->passing_criteria, true);
            if (
                isset($criteria[0]['lms_mcq']) &&
                $criteria[0]['lms_mcq'] == 'Y'
            ) {
                $mcqVaild = 'Y';
            } else {
                $mcqVaild = 'N';
            }
        } else {
            $mcqVaild = 'Y';
        }

        $npsCountOneMonth = $this->NPSFormRepository->getNPSData(
            $id,
            NPSForm::SURVEY_TYPE_1
        );
        $npsCountComplete = $this->NPSFormRepository->getNPSData(
            $id,
            NPSForm::SURVEY_TYPE_2
        );

        $allreasons = $this->getNPSFormReason();

        // get assignment created_at data for checking
        $assignment_created_at = StudentAssignment::where(
            'enrollment_id',
            $surveyData->id
        )->first();

        if (
            $assignment_created_at->created_at &&
            strtotime($assignment_created_at->created_at) <
                strtotime('-30 days') &&
            $npsCountOneMonth == 0
        ) {
            return $this->apiResponse([
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_1,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name ?? '',
                'batch_name' => $surveyData->batch->batch_date ?? '',
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollment_Id' => $surveyData->id ?? '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        }

        if (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 1 &&
            $mcqVaild == 'Y' &&
            $npsCountComplete == 0
        ) {
            return $this->apiResponse([
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name ?? '',
                'batch_name' => $surveyData->batch->batch_date ?? '',
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollment_Id' => $surveyData->id ? $surveyData->id : '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        }

        if (
            $surveyData->completed == 1 &&
            $surveyData->mcq_completed == 0 &&
            $mcqVaild == 'N' &&
            $npsCountComplete == 0
        ) {
            return $this->apiResponse([
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_2,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name ?? '',
                'batch_name' => $surveyData->batch->batch_date ?? '',
                'course_id' => $surveyData->course->id ?? '',
                'batch_id' => $surveyData->batch->id ?? '',
                'enrollment_Id' => $surveyData->id ?? '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        }

        return $this->apiResponse([
            'status' => 1,
            'message' => 'survey Not needed '
        ]);
    }

    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getNPSFormReason(): mixed
    {
        return ListingNPSFormReasonResource::collection(
            $this->NPSFormReasonRepository->getNPSReasonListing()
        )->additional([
            'meta' => [
                'total' => $this->NPSFormReasonRepository->NPSReasonCount()
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function graph_index(): mixed
    {
        $allData[] = [
            'number',
            'Count',
            '{role: "annotation"}',
            '{role: "style"}'
        ];
        $val = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->NPSFormRepository->graphSearch();

        // generating allData array
        for ($i = 0; $i <= 10; $i++) {
            for ($j = 0; $j < count($data); $j++) {
                if ($data[$j]->rating == $i) {
                    $val = $val + 1;

                    if ($data[$j]->rating < 7) {
                        $detractor += 1;
                    }
                    if ($data[$j]->rating > 6 && $data[$j]->rating < 9) {
                        $passive += 1;
                    }
                    if ($data[$j]->rating > 8 && $data[$j]->rating < 11) {
                        $promoter += 1;
                    }
                }
            }
            if ($i == 0) {
                $color = 'color:#ef7a88';
            }
            if ($i == 1) {
                $color = 'color:#ef7a88';
            }
            if ($i == 2) {
                $color = 'color:#ef7a88';
            }
            if ($i == 3) {
                $color = 'color:#ef7a88';
            }
            if ($i == 4) {
                $color = 'color:#ef7a88';
            }
            if ($i == 5) {
                $color = 'color:#ef7a88';
            }
            if ($i == 6) {
                $color = 'color:#ef7a88';
            }
            if ($i == 7) {
                $color = 'color:#efd47b';
            }
            if ($i == 8) {
                $color = 'color:#efd47b';
            }
            if ($i == 9) {
                $color = 'color:#78e3a4';
            }
            if ($i == 10) {
                $color = 'color:#78e3a4';
            }

            array_push($allData, [$i, $val, "$val", $color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $no_of_response = count($data); // total no. of responses
        $promoterPer = $no_of_response
            ? number_format(($promoter / $no_of_response) * 100, 2)
            : 0; // promoter percentage
        $detractorPer = $no_of_response
            ? number_format(($detractor / $no_of_response) * 100, 2)
            : 0; // detractor percentage
        $passivePer = $no_of_response
            ? number_format(($passive / $no_of_response) * 100, 2)
            : 0; // passive percentage
        $nps = $promoterPer - $detractorPer; // total nps

        // complete condition for totalEligible
        $con1 = $this->NPSFormRepository->completed_enrollment();

        $con2 = $this->NPSFormRepository->historical_date_range();

        // $course = $this->NPSFormRepository->course_data();
        // return $course;

        // $batch = $this->NPSFormRepository->batch_data();

        $totalEnrolledStudents = $this->totalEnrolledStudents();

        $totalStudents = $data->groupBy('student_id')->count();

        $totalEligible = $con1 + $con2;

        $submittedPer =
            $totalEligible != 0 ? ($no_of_response / $totalEligible) * 100 : 0; // Submitted NPS percentage

        // ($totalSubmitted > 0) ? $totalSubmitted . " (".(number_format(($totalSubmitted * 100)/$totalEligible , 2))."%)" : 0;

        return $this->apiResponse([
            'allData' => $allData,
            'countDetractor' => $detractor,
            'dectractorPercentage' => number_format($detractorPer, 2) . '%',
               
            'countPassive' => $passive,
            'passivePercentage' => number_format($passivePer, 2) . '%',

            'countPro' => $promoter,
            'promoterPercentage' => number_format($promoterPer, 2) . '%',
            'nps' => floor($nps),
            'responseCode' => 1,
            // 'totalEligible' => $totalEligible ? $totalEligible : 0,
            'totalEnrolledStudents' => $totalEnrolledStudents,
            'totalStudents' => $totalStudents,
            // 'totalSubmitted' =>
            //     $no_of_response . '(' . number_format($submittedPer, 2) . '%)'
            'totalNpsSubmitted' => $no_of_response,
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function graph_index1(): mixed
    {
        $allData[] = [
            'number',
            'Count',
            '{role: "annotation"}',
            '{role: "style"}'
        ];
        $val = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->NPSFormRepository->graphSearch1();

        // generating allData array
        for ($i = 0; $i <= 10; $i++) {
            for ($j = 0; $j < count($data); $j++) {
                if ($data[$j]->rating == $i) {
                    $val = $val + 1;

                    if ($data[$j]->rating < 7) {
                        $detractor += 1;
                    }
                    if ($data[$j]->rating > 6 && $data[$j]->rating < 9) {
                        $passive += 1;
                    }
                    if ($data[$j]->rating > 8 && $data[$j]->rating < 11) {
                        $promoter += 1;
                    }
                }
            }
            if ($i == 0) {
                $color = 'color:#ef7a88';
            }
            if ($i == 1) {
                $color = 'color:#ef7a88';
            }
            if ($i == 2) {
                $color = 'color:#ef7a88';
            }
            if ($i == 3) {
                $color = 'color:#ef7a88';
            }
            if ($i == 4) {
                $color = 'color:#ef7a88';
            }
            if ($i == 5) {
                $color = 'color:#ef7a88';
            }
            if ($i == 6) {
                $color = 'color:#ef7a88';
            }
            if ($i == 7) {
                $color = 'color:#efd47b';
            }
            if ($i == 8) {
                $color = 'color:#efd47b';
            }
            if ($i == 9) {
                $color = 'color:#78e3a4';
            }
            if ($i == 10) {
                $color = 'color:#78e3a4';
            }

            array_push($allData, [$i, $val, "$val", $color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $no_of_response = count($data); // total no. of responses
        $promoterPer = $no_of_response
            ? number_format(($promoter / $no_of_response) * 100, 2)
            : 0; // promoter percentage
        $detractorPer = $no_of_response
            ? number_format(($detractor / $no_of_response) * 100, 2)
            : 0; // detractor percentage
        $passivePer = $no_of_response
            ? number_format(($passive / $no_of_response) * 100, 2)
            : 0; // passive percentage
        $nps = $promoterPer - $detractorPer; // total nps

        // complete condition for totalEligible
        $con1 = $this->NPSFormRepository->completed_enrollment();

        $con2 = $this->NPSFormRepository->historical_date_range();

        // $course = $this->NPSFormRepository->course_data();
        // return $course;

        // $batch = $this->NPSFormRepository->batch_data();

        $totalEligible = $con1 + $con2;

        $submittedPer =
            $totalEligible != 0 ? ($no_of_response / $totalEligible) * 100 : 0; // Submitted NPS percentage

        // ($totalSubmitted > 0) ? $totalSubmitted . " (".(number_format(($totalSubmitted * 100)/$totalEligible , 2))."%)" : 0;

        return $this->apiResponse([
            'allData' => $allData,
            'countDetractor' =>
                $detractor . '(' . number_format($detractorPer, 2) . '%)',
            'countPassive' =>
                $passive . '(' . number_format($passivePer, 2) . '%)',
            'countPro' =>
                $promoter . '(' . number_format($promoterPer, 2) . '%)',
            'nps' => floor($nps),
            'responseCode' => 1,
            'totalEligible' => $totalEligible ? $totalEligible : 0,
            'totalSubmitted' =>
                $no_of_response . '(' . number_format($submittedPer, 2) . '%)'
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function export(): JsonResponse
    {
        $filename = 'nps-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'NPS';
        $data['subject1'] = 'NPS CSV Export Started';
        $data['subject2'] = 'NPS CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url("exports/tmp/nps/{$filename}");

        $this->excel
            ->queue(new NPSExport(), "exports/tmp/nps/{$filename}", 's3')
            ->chain([new NPSCSVDownload(request()?->user(), $data)]);

        return apiResponse('', 'NPS Csv file exporting started');
    }


    public function totalEnrolledStudents()
    {
        $staticDate = env('STATIC_ENROLLMENT_DATE' ?? '2024-01-01 00:00:00');

        return Enrollment::select('student_id', 'created_at')
            ->where('created_at', '>', $staticDate)
            ->groupBy('student_id')
            ->get()
            ->count();
    }

    
     /**
      * @return JsonResponse
      * This method will return Least and most liked reasons
      */
    public function npsReports($value)
    {
        $query = NPSFormReasonMapingV2::selectRaw('reason_id, COUNT(reason_id) as count')
            ->groupBy('reason_id')
            ->with([
                'NPSFormReason' => function ($query) {
                    $query->select('id', 'question');
                }
            ]);

        if ($value == 0) {
            $query->where('reason_parent_id', NPSFormReason::LikeQuestionId);
        } else {
            $query->where('reason_parent_id', NPSFormReason::DisLikeQuestionId);
        }

        $npsReasons = $query->get();

        // Manually map the results to an array of arrays
        $data = $npsReasons->map(function ($item) {
            return [
                // $item->reason_id,
                $item->NPSFormReason->question,
                $item->count,
            ];
        })->toArray();

        // Return the response with additional metadata
        return response()->json([
            'data' => $data,
            'message' => 'Success',
            'status' => 'success',
        ]);
    }

      

    /**
     * @return JsonResponse
     * This method will return Bootcamps for which nps has been done with reports
     */

    public function npsBootcampData()
    {
        $rows = request('rows', 15);
     
        $bootcampsData =  $this->NPSBootcampRepository->allWithSearch(['*'], [], $rows);

        $data = BootcampNPSResource::collection($bootcampsData);

        $totStudents = 0;
        $totNpsSubmission = 0;
        $promoter = 0;
        $detractor = 0;

        $totals = $this->NPSBootcampRepository->calculateTotals();
    
        $totStudents = $totals['total_students'];
        $totNpsSubmission = $totals['total_responses'];
        $promoter = $totals['total_promoters'];
        $detractor = $totals['total_detractors'];

        $nps = $totNpsSubmission != 0 ? floor((($promoter-$detractor)/$totNpsSubmission)*100) : 0;

        return $data->additional([
            'meta' => [
                'nps' => $nps,
                'totalStudents' => $totStudents,
                'totalNpsSubmitted' => $totNpsSubmission,
                'range' => $this->calculateRangeForNpsReportsData($rows, $this->NPSBootcampRepository),
            ],
        ]);
    }

    /**
     * @return JsonResponse
     * This method will return Packages for which nps has been done
     */
    public function npsPackageData()
    {
        $totStudents = 0;
        $totNpsSubmission = 0;
        $promoter = 0;
        $detractor = 0;

        $rows = request('rows') ?? 15;

        $packagesData =  $this->NPSPackageRepository->allWithSearch(
            ['*'],
            [],
            $rows, 
        );

        $data = LibraryNPSResource::collection($packagesData);

        $totStudents = $packagesData->sum('total_students');
        $totNpsSubmission = $packagesData->sum('total_responses');
        $promoter = $packagesData->sum('promoters');
        $detractor = $packagesData->sum('detractors');

        $nps = $totNpsSubmission != 0 ? floor((($promoter-$detractor)/$totNpsSubmission)*100) : 0;

        return $data->additional([
                'meta' => [
                    'nps' => $nps,
                    'totalStudents' => $totStudents,
                    'totalNpsSubmitted' => $totNpsSubmission,
                    'range' => $this->calculateRangeForNpsReportsData($rows, $this->NPSPackageRepository)

                ]
            ]);
    }


    public function npsCoureseData()
    {
        $totStudents = 0;
        $totNpsSubmission = 0;
        $promoter = 0;
        $detractor = 0;

        $rows = request('rows') ?? 15;

        $packagesData =  $this->NPSCourseRepository->allWithSearch(
            ['*'],
            [],
            $rows, 
        );

        $data = NPSCourseResource::collection($packagesData);

        $totStudents = $packagesData->sum('total_students');
        $totNpsSubmission = $packagesData->sum('total_responses');
        $promoter = $packagesData->sum('promoters');
        $detractor = $packagesData->sum('detractors');

        $nps = $totNpsSubmission != 0 ? floor((($promoter-$detractor)/$totNpsSubmission)*100) : 0;

        return $data->additional([
                'meta' => [
                    'nps' => $nps,
                    'totalStudents' => $totStudents,
                    'totalNpsSubmitted' => $totNpsSubmission,
                    'range' => $this->calculateRangeForNpsReportsData($rows, $this->NPSCourseRepository)

                ]
            ]);
    }

    public function calculateRangeForNpsReportsData($rows, $repo): array
    {

        $totalRecordsCount = $repo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $repo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $repo->allWithSearchCountWithPreviousPageCursor(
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


    /**
     * @param $data
     * This method will return nps data for all nps 
     */
    public function npsData($data)
    {
        $totStudents = 0;
        $totNpsSubmission = 0;
        $promoter = 0;
        $detractor = 0;

        $no_of_response = count($data); // total no. of responses
       
        for($i = 0; $i < $no_of_response; $i++){

            if ($data[$i]->rating < 7) {
                $detractor += 1;
            }
            if ($data[$i]->rating > 8) {
                $promoter += 1;
            }
        }

        $promoterPer = $no_of_response
        ? number_format(($promoter / $no_of_response) * 100, 2)
        : 0; // promoter percentage
        $detractorPer = $no_of_response
        ? number_format(($detractor / $no_of_response) * 100, 2)
        : 0; // detractor percentage

        $nps = $promoterPer - $detractorPer; 

        $totalStudents = $data->groupBy('student_id')->count();

        return [
            'nps' => $nps,
            'totalStudents' => $totalStudents,
            'totalNpsSubmitted' => $no_of_response
        ];
    }
    
    
    // public function npsLibraryData()
    // {

    //     $totStudents = 0;
    //     $totNpsSubmission = 0;
    //     $promoter = 0;
    //     $detractor = 0;

    //     // Define the number of items per page if limit is not provided
    //     $rows = 15;
    //     if (request()?->has('rows')) {
    //         $rows = (int) request('rows');
    //     }

    //     $page = 1;
    //     if (request()?->has('page')) {
    //         $page = (int) request('page');
    //     }

    //     // Adjust the sort order for  pagination
    //     if (request()?->has('sort')) {
    //         $sort = request('sort');
    //         $sortOrder = ($sort === 'asc') ? 'asc' : 'desc';
    //     } else {
    //         $sortOrder = 'desc';
    //     }

    //     $bootcampsQuery = DB::table('nps_package_data')
    //                         ->select('*')
    //                         ->orderBy('nps', $sortOrder);

    //     // Apply cursor pagination
    //     // return ($bootcampsQuery->get());
    //     $bootcamps = $bootcampsQuery->Paginate($rows,['*'],'',$page);

    //     // Transform the paginated results
    //     $data = $bootcamps->map(function ($bootcamp) use (&$totStudents, &$totNpsSubmission, &$promoter, &$detractor) {
            

    //         $nps = (float) $bootcamp->nps;
    //         $totStudents += $bootcamp->total_students;
    //         $totNpsSubmission += $bootcamp->total_responses;

    //         $promoter += $bootcamp->promoters;
    //         $detractor += $bootcamp->detractors;

    //         return [
    //             'package_id' => $bootcamp->package_id,
    //             'package_name' => $bootcamp->package_name,
    //             'nps' => floor($nps),
    //             'totalStudents' => (int) $bootcamp->total_students,
    //             'totalNpsSubmitted' => (int) $bootcamp->total_responses
    //         ];

    //     });

    //     return LibraryNPSResource::collection($data)->additional([
    //             'meta' => [
    //                 'total' => $bootcamps->total(),
    //                 'current_page' => $bootcamps->currentPage(),
    //                 'last_page' => $bootcamps->lastPage(),
    //                 'per_page' => $bootcamps->perPage(),
    //                 'nps' => 0,
    //                 'totalStudents' => $totStudents,
    //                 'totalNpsSubmitted' => $totNpsSubmission
    //             ]
    //         ]);

    // }














   

    // public function npsCourseData()
    // {
    //     //define rows
    //     $rows = request('rows') ? request('rows') : 15;

    //     $short = 
        

    // }
    



}
