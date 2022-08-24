<?php

namespace Modules\ClassCSAT\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\ClassCSAT\Exports\ClassCSATExport;
use Modules\ClassCSAT\Http\Resources\ClassCSATFormReasonResource;
use Modules\ClassCSAT\Http\Resources\ClassListResource;
use Modules\ClassCSAT\Jobs\ClassCSATCSVDownload;
use Modules\ClassCSAT\Jobs\ClassCSATCSVExportStartedJob;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormReasonRepositoryInterface;
use Modules\ClassCSAT\Repositories\Interfaces\ClassCSATFormRepositoryInterface;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;

trait ClassCSATTrait{
    private ClassCSATFormRepositoryInterface $ClassCSATFormRepository;
    private ClassCSATFormReasonRepositoryInterface $ClassCSATFormReasonRepository;
    private Excel $excel;

    public function __construct(
        ClassCSATFormRepositoryInterface $ClassCSATFormRepository,
        ClassCSATFormReasonRepositoryInterface $ClassCSATFormReasonRepository,
        Excel $excel
    ) {
        $this->ClassCSATFormRepository = $ClassCSATFormRepository;
        $this->ClassCSATFormReasonRepository = $ClassCSATFormReasonRepository;
        $this->excel = $excel;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->ClassCSATFormRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->ClassCSATFormRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->ClassCSATFormRepository->allWithSearchCountWithPreviousPageCursor(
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
     * @param $rating
     * @return mixed
     */
    public function getCSATQuestionsAccordingToRating($rating): mixed
    {
        if($rating >= 4){
            $question = ClassCSATFormReasonResource::make($this->ClassCSATFormReasonRepository->findById(26));
        }
        
        if($rating == 3){
            $question = ClassCSATFormReasonResource::make($this->ClassCSATFormReasonRepository->findById(12));
        }

        if($rating < 3){
            $question = ClassCSATFormReasonResource::make($this->ClassCSATFormReasonRepository->findById(1));
        }
        
        return $question;
    }

     /**
     * Display a listing of the resource.
     * @param $rating
     * @return mixed
     */
    public function getCourseBatch($course)
    {
        $courses = $course->map(function($cou){
            $course = Course::where('id', $cou->course_id)->select('course_name')->first();

            $batch = ClassCourseBatch::where('class_course_mapping_id', $cou->id)->get();
            $batches = $batch->map(function($bat){
                return CourseBatch::where('id', $bat->batch_id)->select('batch_date')->first();
            });

            $batch_date = $batches->map(function($bd){
                return $bd->batch_date;
            });

            return [
                'course_name' => $course->course_name,
                'batch_name' => $batch_date,
            ];
        });
        return $courses;
    }



    /**
     * @return JsonResponse
     */
    public function graph_index(): JsonResponse
    {
        $allData[] = ['number','Count','{role: "annotation"}','{role: "style"}'];
        $val = 0;
        $total = 0;

        $promoter = 0;
        $passive = 0;
        $detractor = 0;

        // allData for graph
        $data = $this->ClassCSATFormRepository->graphSearch();

        // generating allData array
        for ($i = 1; $i <= 5; $i++) {
            for ($j = 0; $j < count($data); $j++) {
                if ($data[$j]->rating == $i) {
                    $val = $val + 1;
                    $total += $data[$j]->rating;

                    if ($data[$j]->rating < 3) {
                        $detractor += 1;
                    }
                    if ($data[$j]->rating == 3) {
                        $passive += 1;
                    }
                    if ($data[$j]->rating > 3) {
                        $promoter += 1;
                    }
                }
            }
            if($i==1){
                $color = "color:#ef7a88";
            }
            if($i==2){
                $color = "color:#ef7a88";
            }
            if($i==3){
                $color = "color:#efd47b";
            }
            if($i==4){
                $color = "color:#78e3a4";
            }
            if($i==5){
                $color = "color:#78e3a4";
            }
            
            array_push($allData, [$i, $val, $val,$color]); // main array generating from here
            $val = 0;
        }

        // Calculation
        $totalSubmitted = count($data); // total no. of responses
        $csat = $totalSubmitted ? number_format(($promoter / $totalSubmitted) * 100, 2) : 0;
        $countPro = $totalSubmitted ? number_format(($promoter / $totalSubmitted) * 100): 0; // promoter percentage
        $countDetractor = $totalSubmitted ? ($detractor / $totalSubmitted) * 100 : 0; // detractor percentage
        $countPassive = $totalSubmitted ? ($passive / $totalSubmitted) * 100 : 0; // passive percentage
        $avgRating =  ($totalSubmitted) ? number_format(($total / $totalSubmitted),2) : 0;


        return $this->apiResponse([
            'totalEligible' => $totalSubmitted ? $totalSubmitted : 0,
            'totalSubmitted' => $totalSubmitted,
            'countPro' => $promoter."(".number_format($countPro,2)."%)",
            'countPassive' => $passive."(".number_format($countPassive,2)."%)",
            'countDetractor' => $detractor."(".number_format($countDetractor,2)."%)",
            'csat' => number_format($csat,2),
            'allData' => $allData,
            'avgRating' => number_format($avgRating,2),
            'responseCode' => 1
        ]);
    }

   /**
     * @param Request $request
     * @return JsonResponse
     */
    public function checkAvailable(Request $request):JsonResponse
    {
        Validator::make($request->all(), [
            'class_date_relation_id' => ['required',"exists:class_occurrance_date,id"],
            'student_id' => ['required',"exists:students,id"]
        ])->validate();
        
        $countEnroll = $this->ClassCSATFormRepository->checkIfDuplicate(
            $request->student_id,
            $request->class_date_relation_id,
        );
        
        if($countEnroll){
            return $this->apiResponse([],'Already Submitted',statusCode: 200);
        } else {
            return $this->apiResponse([],'Elligable for Submission',statusCode:201);
        }
    }

    public function export()
    {
        $filename = 'class-csat-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Class CSAT';
        $data['subject1'] = 'Class CSAT CSV Export Started';
        $data['subject2'] = 'Class CSAT CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url("exports/tmp/class-csat/{$filename}");


        ClassCSATCSVExportStartedJob::dispatch($data,auth()->user());


        $this->excel
            ->queue(
                new ClassCSATExport(),
                "exports/tmp/class-csat/{$filename}",
                's3'
            )
            ->chain([
                new ClassCSATCSVDownload(
                    request()?->user(),
                    $data
                )
            ]);
        return apiResponse('', 'Class CSAT Csv file exporting started','success');  
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function class_list(): AnonymousResourceCollection
    {
        return ClassListResource::collection(
            $this->ClassCSATFormRepository->searchClass()
        )->additional([
            'meta' => [
                'total' => $this->ClassCSATFormRepository->searchClassCount(),
            ]
        ]);
    }

}