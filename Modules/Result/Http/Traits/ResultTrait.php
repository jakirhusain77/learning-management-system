<?php

namespace Modules\Result\Http\Traits;

use DB;
use Maatwebsite\Excel\Excel;
use Modules\Assignment\Entities\Assignment;
use Modules\Result\Exports\ResultExport;
use Modules\Result\Http\Controllers\ResultController;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;

trait ResultTrait
{
    private ResultRepositoryInterface $resultRepo;
    private ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo;
    private Excel $excel;

    public function __construct(
        ResultRepositoryInterface $resultRepo,
        ResultExerciseScoreRepositoryInterface $resultExerciseScoreRepo,
        Excel $excel
    ) {
        $this->resultRepo = $resultRepo;
        $this->resultExerciseScoreRepo = $resultExerciseScoreRepo;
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
}
