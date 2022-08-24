<?php

namespace Modules\NPS\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\NPS\Entities\NPSForm;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\NPS\Exports\NPSExport;
use Modules\NPS\Http\Resources\ListingNPSFormReasonResource;
use Modules\NPS\Http\Resources\NPSFormReasonResource;
use Modules\NPS\Http\Resources\NPSFormResource;
use Modules\NPS\Http\Resources\NPSSurveyResource;
use Modules\NPS\Jobs\NPSCSVDownload;
use Modules\NPS\Jobs\NPSCSVExportStartedJob;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

trait NPSTrait
{
    private NPSFormRepositoryInterface $NPSFormRepository;
    private NPSFormReasonRepositoryInterface $NPSFormReasonRepository;
    private NPSFormReasonMapinRepositoryInterface $NPSFormReasonMapinRepository;
    private EnrollmentRepositoryInterface $EnrollmentRepository;
    private Excel $excel;

    public function __construct(
        NPSFormRepositoryInterface $NPSFormRepository,
        NPSFormReasonRepositoryInterface $NPSFormReasonRepository,
        NPSFormReasonMapinRepositoryInterface $NPSFormReasonMapinRepository,
        EnrollmentRepositoryInterface $EnrollmentRepository,
        Excel $excel
    ) {
        $this->NPSFormReasonRepository = $NPSFormReasonRepository;
        $this->EnrollmentRepository = $EnrollmentRepository;
        $this->NPSFormReasonMapinRepository= $NPSFormReasonMapinRepository;
        $this->NPSFormRepository = $NPSFormRepository;
        $this->excel = $excel;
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
     * Display a listing of the resource.
     * @return mixed
     */
    public function getNPSFormReason(): mixed
    {
        return ListingNPSFormReasonResource::collection(
            $this->NPSFormReasonRepository->getNPSReasonListing()
        )->additional([
            'meta' => [
                'total' => $this->NPSFormReasonRepository->NPSReasonCount(),
            ]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchNPSReasonsWithArray(): JsonResponse
    {
        return apiResponse($this->NPSFormReasonRepository->searchNPSReasonsWithArray());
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
        $assignment_created_at = StudentAssignment::where('enrollment_id', $surveyData->id)->first();

        if (
            $assignment_created_at->created_at &&
            strtotime($assignment_created_at->created_at) <
                strtotime('-30 days') &&
            $npsCountOneMonth == 0
        ) {
            return $this->apiResponse( [
                'status' => 1,
                'survey_status' => NPSForm::SURVEY_TYPE_1,
                'name' => $surveyData->student->full_name,
                'email' => $surveyData->student->email,
                'course_name' => $surveyData->course->course_name
                    ?? '',
                'batch_name' => $surveyData->batch->batch_date
                    ?? '',
                'course_id' => $surveyData->course->id
                    ??'',
                'batch_id' => $surveyData->batch->id
                    ?? '',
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
                'course_name' => $surveyData->course->course_name
                    ?? '',
                'batch_name' => $surveyData->batch->batch_date
                    ?? '',
                'course_id' => $surveyData->course->id
                    ?? '',
                'batch_id' => $surveyData->batch->id
                    ?? '',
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
                'course_name' => $surveyData->course->course_name
                    ??'',
                'batch_name' => $surveyData->batch->batch_date
                    ??'',
                'course_id' => $surveyData->course->id
                    ?? '',
                'batch_id' => $surveyData->batch->id
                    ?? '',
                'enrollment_Id' => $surveyData->id ?? '',
                'resones' => $allreasons,
                'message' => ''
            ]);
        } 
        
        return $this->apiResponse( [
            'status' => 1,
            'message' => 'survey Not needed '
        ]);
    }


    /**
     * @return JsonResponse
     */
    public function graph_index(): mixed
    {
        $allData[] = ['number','Count','{role: "annotation"}','{role: "style"}'];
        $val = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->NPSFormRepository->graphSearch();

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
            if($i==0){
                $color = "color:#ef7a88";
            }
            if($i==1){
                $color = "color:#ef7a88";
            }
            if($i==2){
                $color = "color:#ef7a88";
            }
            if($i==3){
                $color = "color:#ef7a88";
            }
            if($i==4){
                $color = "color:#ef7a88";
            }
            if($i==5){
                $color = "color:#ef7a88";
            }
            if($i==6){
                $color = "color:#ef7a88";
            }
            if($i==7){
                $color = "color:#efd47b";
            }
            if($i==8){
                $color = "color:#efd47b";
            }
            if($i==9){
                $color = "color:#78e3a4";
            }
            if($i==10){
                $color = "color:#78e3a4";
            }

            array_push($allData, [$i, $val,"$val", $color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $no_of_response = count($data); // total no. of responses
        $promoterPer = $no_of_response ? number_format(($promoter / $no_of_response) * 100, 2) : 0; // promoter percentage
        $detractorPer = $no_of_response ? number_format(($detractor / $no_of_response) * 100, 2) : 0; // detractor percentage
        $passivePer = $no_of_response ? number_format(($passive / $no_of_response) * 100, 2) : 0; // passive percentage
        $nps = $promoterPer - $detractorPer; // total nps
        
        // complete condition for totalEligible
        $con1 = $this->NPSFormRepository->completed_enrollment();
        
        $con2 = $this->NPSFormRepository->historical_date_range();

        // $course = $this->NPSFormRepository->course_data();
        // return $course;
        
        // $batch = $this->NPSFormRepository->batch_data();
        
        $totalEligible = $con1 + $con2;

        $submittedPer = ($totalEligible != 0) ? (($no_of_response / $totalEligible) * 100) : 0; // Submitted NPS percentage

        // ($totalSubmitted > 0) ? $totalSubmitted . " (".(number_format(($totalSubmitted * 100)/$totalEligible , 2))."%)" : 0;

        return $this->apiResponse([
            'allData'           => $allData,
            'countDetractor'    => $detractor."(".number_format($detractorPer,2)."%)",
            'countPassive'      => $passive."(".number_format($passivePer,2)."%)",
            'countPro'          => $promoter."(".number_format($promoterPer,2)."%)",
            'nps'               => floor($nps),
            'responseCode'      => 1,
            'totalEligible'     => $totalEligible ? $totalEligible : 0,
            'totalSubmitted'    => $no_of_response."(".number_format($submittedPer,2)."%)"
        ]);
    }


    /**
     * @param Request $request
     */
    public function export(Request $request)
    {
        $filename = 'nps-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'NPS';
        $data['subject1'] = 'NPS CSV Export Started';
        $data['subject2'] = 'NPS CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url("exports/tmp/nps/{$filename}");


        NPSCSVExportStartedJob::dispatch($data,auth()->user());


        $this->excel
            ->queue(
                new NPSExport(),
                "exports/tmp/nps/{$filename}",
                's3'
            )
            ->chain([
                new NPSCSVDownload(
                    request()?->user(),
                    $data
                )
            ]);
        return apiResponse('', 'NPS Csv file exporting started','success');
        return $this->excel->download(
            new NPSExport($this->NPSFormRepository),
            'NPS.csv',
            Excel::CSV
          );
    }
}
