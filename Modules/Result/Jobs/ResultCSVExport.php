<?php

namespace Modules\Result\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\Result;
use Modules\Result\Notifications\ResultsCsvCompletedNotification;

class ResultCSVExport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'results-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/results';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Result',
            'subject1' => 'Result CSV Export Started',
            'subject2' => 'Result CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        try {
            $handle = fopen($localFileName, 'w');
            if ($handle === false) {
                throw new \Exception('Failed to open file for writing: ' . $localFileName);
            }

    
        // DYNAMIC HEADER
        $headers = [
            'Enrollment Code',
            'Student Name',
            'Phone No',
            'Country Code',
            'Course Name',
            'Batch',
            'Assignment No',
            // 'Assignment Code',
            'Exercise Type',
            'Topic',
            'Plagiarism',
            'Submitted Date',
            'Evaluator',
            'Evaluation Date',
            'Mark Deduction',
            
            'Student’s availability for taking calls',
            'Enrollment Status'
        ];

        // CHECK MAX SCORES NUMBER FOR RESULT TABLE
        // if (count($this->getResults()) > 0) {
        //     $exercise_count = [];
        //     foreach ($this->getResults() as $result) {
        //         $exercise = $result->resultExerciseScores;
        //         $exercise_count[] = count($exercise);
        //     }
        //     $max_count = max($exercise_count);
        //     if ($max_count > 0) {
        //         $scores = [];
        //         for ($i = 1; $i <= $max_count; $i++) {
        //             $headers[] = 'Score - ' . $i;
        //         }
        //     }
        // }


        $exercise_count = [];
            $this->getResults()->chunk(1000, function ($results) use (&$exercise_count) {
                foreach ($results as $result) {
                    $exercise = $result->resultExerciseScores;
                    $exercise_count[] = count($exercise);
                }
            });

            $max_count = max($exercise_count);
            if ($max_count > 0) {
                for ($i = 1; $i <= $max_count; $i++) {
                    $headers[] = 'Score - ' . $i;
                }
            }

        fputcsv($handle, $headers);

        // $this->getResults()->chunk(1000, function ($results) use ($handle) {
        //     $output = [
        //         $result->student_assignment->enrollment->enrollment_code,
        //         $result->student->full_name,
        //         $result->student->phone,
        //         $result->student->countryRelation?->phone_code,
        //         $result->student_assignment->enrollment->course->course_name,
        //         $result->student_assignment->enrollment->batch->batch_date ??
        //         null,
        //         $result->student_assignment->id,
        //         // $result->student_assignment->assignment->assignment_code,
        //         $result->student_assignment->assignment->assignment_type === 0
        //             ? 'Subjective'
        //             : 'Written',
        //         $result->student_assignment->assignment->topic->title ?? null,
        //         $result->plagiarism_result,
        //         $result->submitted_date,
        //         $result->evaluator?->full_name,
        //         $result->evaluation_date,
        //         $result->waive_marks,
                
        //         getStudentWeeklyAvailability(
        //             $result->student->weekdayAvailability
        //         ),
        //         $result->student_assignment->enrollment->status ==Enrollment::ACTIVE ?  'Enrollment Active' : 'Enrollment Deactivated',
        //     ];

        //     // GET RESULT EXERCISES SCORE & PUT IT IN CSV'S COLUMN
        //     if (count($this->getResults()) > 0) {
        //         foreach ($result->resultExerciseScores as $score) {
        //             $output[] = $score->obtain_marks;
        //         }
        //     }

        //     fputcsv($handle, $output);
        // });

        $this->getResults()->chunk(1000, function ($results) use ($handle) {
            foreach ($results as $result) {
                $output = [
                    $result->student_assignment->enrollment->enrollment_code,
                    $result->student->full_name,
                    $result->student->phone,
                    $result->student->countryRelation?->phone_code,
                    $result->student_assignment->enrollment->course->course_name,
                    $result->student_assignment->enrollment->batch->batch_date ?? null,
                    $result->student_assignment->id,
                    $result->student_assignment->assignment->assignment_type === 0 ? 'Subjective' : 'Written',
                    $result->student_assignment->assignment->topic->title ?? null,
                    $result->plagiarism_result,
                    $result->submitted_date,
                    $result->evaluator?->full_name,
                    $result->evaluation_date,
                    $result->waive_marks,
                    getStudentWeeklyAvailability($result->student->weekdayAvailability),
                    $result->student_assignment->enrollment->status == Enrollment::ACTIVE ? 'Enrollment Active' : 'Enrollment Deactivated',
                ];

                // GET RESULT EXERCISES SCORE & PUT IT IN CSV'S COLUMN
                foreach ($result->resultExerciseScores as $score) {
                    $output[] = $score->obtain_marks;
                }

                fputcsv($handle, $output);
            }
        });

        fclose($handle);
        
        // Check if file exists before uploading
        if (!File::exists($localFileName)) {
            throw new \Exception('The file ' . $localFileName . ' does not exist.');
        }

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );
        
        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new ResultsCsvCompletedNotification($s3FileUrl, $this->user)
        );

        Mail::to($this->user->email)->send(
            new EnrollmentCSVCompletedMail(data: $data)
        );

        } catch (ValidationException $e) {
            \Log::error('Validation error in Result CSV export job: ' . $e->getMessage(), [
                'errors' => $e->errors(),
                'data' => $this->request, // Log the invalid data from the request
            ]);
    
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }
        } catch (\Exception $e) {
            \Log::error('Validation error in  ResultCSV export job: ' . $e->getMessage(), [
                'data' => $this->request, // Log the invalid data from the request
            ]);
    
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }
        }
    }

    /**
     * @return LazyCollection
     */
    private function getResults()
    {
        return Result::query()
            ->searchAndFilter($this->user, $this->request)
            ->with([
                'evaluator',
                'student_assignment.enrollment.batch',
                'student_assignment.enrollment.course',
                'student_assignment.assignment',
                'student_assignment.assignment.topic',
                'student',
                'resultExerciseScores',
                'student.weekdayAvailability.weekDay',
                'student.weekdayAvailability.range'
            ])
            ->orderBy('id');
            // ->lazy();
    }

    private function checkEvaluationStatus($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    Rule::in([
                        'All',
                        'Evaluation Due',
                        'Evaluation OverDue',
                        'Evaluation Completed'
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private function checkSubmittedDatesForIndex($data): array
    {
        $validatedData = Validator::make($data, [
            'submitted_date_from' => ['required', 'date_format:Y-m-d'],
            'submitted_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:submitted_date_from'
            ]
        ])->validate();
        return $validatedData;
    }

    private function checkEvaluationDate($data): array
    {
        $validatedData = Validator::make($data, [
            'evaluation_date_from' => ['required', 'date_format:Y-m-d'],
            'evaluation_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:evaluation_date_from'
            ]
        ])->validate();
        return $validatedData;
    }

    private function checkAssignmentType($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    'integer',
                    Rule::in([
                        Assignment::TYPE_SUBJECTIVE,
                        Assignment::TYPE_WRITTEN
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private function checkBatchIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:course_batches,id']],
            [
                'ids.array' => 'Batch ids should be an array',
                'ids.*.exists' => 'Id should exist in the course batches'
            ]
        )->validate();

        return true;
    }
    
}
