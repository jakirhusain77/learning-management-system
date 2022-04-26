<?php

namespace Modules\Result\Http\Traits;

use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Repositories\Interfaces\CourseEvaluatorMappingRepositoryInterface;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\Result\Exports\ResultExport;
use Modules\Result\Http\Controllers\ResultController;
use Modules\Result\Http\Resources\EvaluatorDetailsResource;
use Modules\Result\Http\Resources\ResultCourseEvaluatorMappingResourse;
use Modules\Result\Http\Resources\ResultResource;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;

trait ResultTrait
{
    private ResultRepositoryInterface $resultRepo;
    private ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo;
    private UserRepositoryInterface $userRepo;
    private CourseRepositoryInterface $courseRepo;
    private CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo;
    private Excel $excel;

    public function __construct(
        ResultRepositoryInterface $resultRepo,
        ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo,
        UserRepositoryInterface $userRepo,
        CourseRepositoryInterface $courseRepo,
        CourseEvaluatorMappingRepositoryInterface $courseEvaluatorMappingRepo,
        Excel $excel
    ) {
        $this->resultRepo = $resultRepo;
        $this->resultExerciseScoreRepo = $resultExerciseScoreRepo;
        $this->userRepo = $userRepo;
        $this->courseRepo = $courseRepo;
        $this->courseEvaluatorMappingRepo = $courseEvaluatorMappingRepo;
        $this->excel = $excel;
    }

    public function export()
    {
        return $this->excel->download(
            new ResultExport($this->resultRepo),
            'results.csv',
            Excel::CSV
        );
    }

    public function createResult($request)
    {
        return DB::transaction(function () use ($request) {
            $file = $request->file('submitted_file');

            // Generate a file name with extension
            $fileName =
                'file_' .
                auth()->user()->id .
                time() .
                '.' .
                $file->getClientOriginalExtension();

            // Save the file
            $path = $file->storePubliclyAs('assignments/files', $fileName);
            $request->request->add([
                'submitted_date' => today()->format('Y-m-d')
            ]);
            $request->request->add([
                'evaluation_date' => today()->format('Y-m-d')
            ]);
            $request->request->add(['submitted_file' => $path]);
            $result = $this->resultRepo->create(
                $request->only([
                    'student_id',
                    'assignment_id',
                    'plagiarism_result',
                    'plagiarism_result_file',
                    'submitted_date',
                    'submitted_file',
                    'evaluation_date'
                ])
            );

            // Adding the default evaluators
            if (
                $result->student_assignment->assignment->assignment_type ===
                Assignment::TYPE_SUBJECTIVE
            ) {
                $result->update([
                    'evaluator_id' =>
                        $result->student_assignment->assignment->course
                            ->default_evaluator_id
                ]);
            } else {
                $result->update([
                    'evaluator_id' =>
                        $result->student_assignment->assignment->course
                            ->default_written_evaluator_id
                ]);
            }

            for (
                $i = 0;
                $i < $result->student_assignment->number_of_exercises;
                $i++
            ) {
                $this->resultExerciseScoreRepo->create([
                    'result_id' => $result->id,
                    'obtain_marks' => 0,
                    'serial_number' => $i + 1
                ]);
            }

            return $result;
        });
    }

    /**
     * @param $evaluator_id
     * @return mixed
     */
    public function getEvaluatorPendingDetails($evaluator_id): mixed
    {
        $data['evaluator'] = EvaluatorDetailsResource::make(
            $this->userRepo->findById($evaluator_id)
        );
        $data[
            'pending_assignment'
        ] = $this->resultRepo->getEvaluatorPendingAssignment($evaluator_id);
        $data[
            'backlog_assignment'
        ] = $this->resultRepo->getEvaluatorBacklogAssignment($evaluator_id);

        $data[
            'total_assignment'
        ] = $this->resultRepo->getEvaluatorTotalAssignment($evaluator_id);

        return $data;
    }

    /**
     * @param $course_id
     * @return JsonResponse
     */
    public function getAllEvaluatorDetails($course_id): JsonResponse
    {
        $evaluator_ids = [];
        $evaluator_details = [];

        $course = $this->courseRepo
            ->findById($course_id)
            ->only('default_evaluator_id', 'default_written_evaluator_id');

        $mappedEvaluator = ResultCourseEvaluatorMappingResourse::collection(
            $this->courseEvaluatorMappingRepo->allWithSpecificCourseWithOutPagination(
                $course_id
            )
        );

        array_push(
            $evaluator_ids,
            $course['default_evaluator_id'],
            $course['default_written_evaluator_id']
        );

        foreach ($mappedEvaluator as $val) {
            array_push($evaluator_ids, $val['evaluator_id']);
        }
        $evaluator_ids = array_unique($evaluator_ids);

        foreach ($evaluator_ids as $id) {
            $evaluator_details[] = $this->getEvaluatorPendingDetails($id);
        }

        return apiResponse($evaluator_details, 'Successfull', 200);
    }

    /**
     * @param $result_id
     * @param Request $request
     * @return JsonResponse
     */
    public function assignEvaluatorSingle(
        Request $request,
        $result_id
    ): JsonResponse {
        Validator::make($request->all(), [
            'evaluator_id' => ['required', 'exists:users,id']
        ])->validate();

        if ($request['change_all']) {
            $result = $this->resultRepo->findById($result_id);

            if ($result->evaluator_id) {
                $update = $this->resultRepo->assignEvaluatorSingle(
                    $result->evaluator_id,
                    $request['evaluator_id']
                );
            }
            if ($update) {
                return apiResponse(
                    [$update],
                    'All pending Assignments assigned to new Evaluator sucessfully',
                    200
                );
            }
        }

        $update = $this->resultRepo->update($result_id, [
            'evaluator_id' => $request['evaluator_id']
        ]);

        if ($update) {
            return apiResponse(
                [$update],
                'Assignment assigned to new Evaluator sucessfully',
                200
            );
        }

        return apiResponse([], 'Something went Wrong', 500);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function assignEvaluatorRoundRobin(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'evaluator_id' => ['required', 'array', 'exists:users,id'],
            'result_id' => ['required_without:current_cond', 'array', 'exists:results,id'],
            'current_cond' => ['required_without:result_id']
        ])->validate();

        $totalEvaluator = count($request['evaluator_id']);
        $i = 0;
        $response = [];

        foreach($request['result_id'] as $res => $val){
            $evalIndex = $i % $totalEvaluator;
            $updateArray = array(
                'evaluator_id' => $request['evaluator_id'][$evalIndex],
            );
            $response[] = $this->resultRepo->update($val,$updateArray);

            $i++;
        }



        return apiResponse([$response], 'Successfull', 200);
    }
}
