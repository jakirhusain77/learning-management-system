<?php

namespace Modules\CourseCompletionMaster\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Modules\CourseCompletionMaster\Emails\CourseCompletionMasterCSVCompletedMail;
use Modules\CourseCompletionMaster\Http\Controllers\CourseCompletionMasterController;
use Modules\CourseCompletionMaster\Notifications\CourseCompletionMasterCsvExportingCompletedNotification;
use Modules\Enrollment\Entities\Enrollment;

class CourseCompletionMasterCSVExport implements ShouldQueue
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
     * @throws FileNotFoundException
     */
    public function handle(): void
    {
        try{     
        $filename =
            'course-completion-master-' . time() . $this->user->id . '.csv';

        // $filePath = "exports/tmp/course-completion-master/{$filename}";
        $fileS3Path = 'exports/tmp/course-completion-master';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Course Completion Master',
            'subject1' => 'Course Completion Master CSV Export Started',
            'subject2' => 'Course Completion Master CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Enrollment Code',
            'Student Name',
            'Student Email',
            'Student Phone',
            'Country_code',
            'Course',
            'Batch',
            'Passing Percentage',
            'submission_subjective_exercise',
            'submission_written_exercies',
            'Status',
            'More Info',
            'Enrollment Added At',
            'Enrollment Code Created',
            'Enrollment Expire At',
            'Enrollment Status',
            'Student’s availability for taking calls'
        ]);

        $this->getCourseCompletionMaster()->chunk(5000, function ($ccmChunk) use ($handle) {
            foreach ($ccmChunk as $ccm) {
            fputcsv($handle, [
                $ccm->enrollment_code,
                $ccm->student->full_name,
                $ccm->student->email,
                $ccm->student->phone,
                $ccm->student?->countryRelation?->phone_code,
                $ccm->course->course_name,
                $ccm->batch->batch_date,
                $ccm->current_percent,
                $this->get_submission_subjective_exercise(
                    app(
                        CourseCompletionMasterController::class
                    )->getSubjectiDoneByStudent($ccm->student->id, $ccm->id),
                    $this->subjectiveOutOf($ccm->passing_criteria)
                ),
                $this->get_submission_written_exercise(
                    $ccm->id,
                    $ccm->student_id,
                    $this->totalWittenExercisesCompleted(
                        $ccm->student_id,
                        $ccm->id,
                        $ccm->bootcamp_id
                    ),
                    $this->writtenOutOf($ccm->passing_criteria) ?? 0
                ),
                $this->getCompleted(
                    $ccm->completed,
                    $ccm->mcq_completed,
                    $ccm->passing_criteria
                ),
                $this->moreTips(
                    $ccm->id,
                    $ccm->student_id,
                    $ccm->bootcamp_id,
                    app(
                        CourseCompletionMasterController::class
                    )->getSubjectiDoneByStudent($ccm->student->id, $ccm->id),
                    $this->totalWittenExercisesCompleted(
                        $ccm->student_id,
                        $ccm->id,
                        $ccm->bootcamp_id
                    ),
                    $this->subjectiveOutOf($ccm->passing_criteria) ?? 0,
                    $this->writtenOutOf($ccm->passing_criteria) ?? 0,
                    $ccm->subjective_passing_percent,
                    $ccm->written_passing_percent,
                    $this->PassPercent($ccm->passing_criteria) ?? 0,
                    $this->writtenPassPercent($ccm->passing_criteria) ?? 0,
                    $this->totalGotPercent(
                        $ccm->subjective_passing_percent,
                        $ccm->written_passing_percent
                    ),
                    $this->totalPassPercent($ccm->passing_criteria) ?? 0
                ),

                $ccm->created_at,
                $ccm->enrollment_code_created_at,
                $ccm->course_expiry_date,
                ($ccm->status == 1) ? 'Active' : 'Inactive',
                getStudentWeeklyAvailability($ccm->student->weekdayAvailability),

            ]);
          }
          unset($ccmChunk);
          gc_collect_cycles();
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notify(
            new CourseCompletionMasterCsvExportingCompletedNotification(
                $s3FileUrl,
                $this->user
            )
        );

        Mail::to($this->user->email)->queue(
            new CourseCompletionMasterCSVCompletedMail(data: $data)
        );
        } catch (\Exception $e) {
            \Log::error('error in courseComplitionMasterCsvExport: ' .$e->getMessage());
        }
    }

    private function getCourseCompletionMaster()
    {
        if (
            Arr::has($this->request, 'course_batch_id') &&
            !is_array($this->request['course_batch_id'])
        ) {
            $this->request['course_batch_id'] = [
                $this->request['course_batch_id']
            ];
        }

        return Enrollment::query()
            ->select(['id', 'enrollment_code', 'student_id', 'batch_id', 'course_id', 'passing_criteria', 'bootcamp_id', 'current_percent', 'created_at', 'status', 'enrollment_code_created_at', 'course_expiry_date','subjective_passing_percent', 'written_passing_percent', 'mcq_completed', 'completed'])
            ->with([
                'student' => function ($query) {
                    $query->select(['id', 'full_name', 'email', 'phone', 'country_id']);
                    $query->with([
                        'countryRelation' => fn ($query) => $query->select(['id', 'phone_code']),
                        'weekdayAvailability' => fn ($query) => $query->with([
                            'weekDay',
                            'range'
                        ]),
                    ]);  
                },
                'course:id,course_name',
                'batch:id,batch_date',
            ])
            // ->where('status', Enrollment::ACTIVE)
            ->whereNotNull('batch_id')
            ->when(
                Arr::has($this->request, 'course_batch_id'),
                fn (Builder $builder) => $builder->whereIn(
                    'batch_id',
                    $this->request['course_batch_id']
                )
            )
            ->when(
                Arr::has($this->request, 'course_id') &&
                    is_array($this->request['course_id']),
                fn (Builder $builder) => $builder->whereIn(
                    'course_id',
                    $this->request['course_id']
                )
            )
            ->when(
                Arr::has($this->request, 'enrollment_code'),
                fn (Builder $builder) => $builder->whereIn(
                    'enrollment_code',
                    $this->request['enrollment_code']
                )
            )
            ->when(
                Arr::has($this->request, 'course_category') && is_array($this->request['course_category']),
                fn (Builder $builder) => $builder->whereHas('course', function (Builder $builder) {
                    $builder->whereIn('course_category_id', $this->request['course_category']);
                })
            )
            ->when(
                Arr::has($this->request, 'max_percent') &&
                    Arr::has($this->request, 'min_percent'),
                fn (Builder $builder) => $builder->whereBetween(
                    'current_percent',
                    [
                        $this->request['min_percent'],
                        $this->request['max_percent']
                    ]
                )
            )
            ->when(
                Arr::has($this->request, 'start_date') &&
                    Arr::has($this->request, 'end_date'),
                fn (Builder $builder) => $builder->whereBetween('created_at', [
                    $this->request['start_date'] . ' 00:00:00',
                    $this->request['end_date'] . ' 23:59:59'
                ])
            )
            ->when(
                !is_null(request('course_expiry_start_date')) &&
                    !is_null(request('course_expiry_end_date')),
                fn (Builder $builder) => $builder->whereBetween(
                    'course_expiry_date',
                    [
                        request('course_expiry_start_date') . ' 00:00:00',
                        request('course_expiry_end_date') . ' 23:59:59'
                    ]
                )
            )
            ->when(
                Arr::has($this->request, 'student_id'),
                fn (Builder $builder) => $builder->whereIn(
                    'student_id',
                    $this->request['student_id']
                )
            )
            ->when(
                Arr::has($this->request, 'completed_passing_criteria') &&
                    $this->request['completed_passing_criteria'] ===
                    'completed',
                fn (Builder $builder) => $builder->where(
                    'completed',
                    Enrollment::COMPLETED
                )
            )
            ->when(
                Arr::has($this->request, 'completed_passing_criteria') &&
                    $this->request['completed_passing_criteria'] ===
                    'not_completed',
                fn (Builder $builder) => $builder->where(
                    'completed',
                    Enrollment::NOT_COMPLETED
                )
            )
            ->when(
                !is_null(request('check_lms_mcq')) &&
                    request('check_lms_mcq') === 'completed',
                function (Builder $builder) {
                    $builder->where(function ($query) {
                        $query->where('passing_criteria', 'LIKE', '%"lms_mcq":"Y"%')
                            ->orWhere('passing_criteria', 'LIKE', '%"lms_mcq":"1"%');
                    })->where('mcq_completed', Enrollment::MCQ_COMPLETED);
                }
            )
            ->when(
                !is_null(request('check_lms_mcq')) &&
                    request('check_lms_mcq') === 'not_completed',
                function (Builder $builder) {
                    $builder->where(function ($query) {
                        $query->where('passing_criteria', 'LIKE', '%"lms_mcq":"N"%')
                            ->orWhere('passing_criteria', 'LIKE', '%"lms_mcq":"1"%');
                    })->where('mcq_completed', Enrollment::MCQ_NOT_COMPLETED);
                }
            )
            ->when(
                Arr::has($this->request, 'enrollment_status'),
                fn (Builder $builder) => $builder->where(
                    'status',
                    $this->request['enrollment_status']
                )
            )
            ->when(
                Arr::has($this->request, 'search'),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            $this->request['search'] . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            $this->request['search'] . '%'
                        );
                })
            )
            ->latest();
            // ->lazy();
    }

    private function get_submission_subjective_exercise(
        $subjective_done,
        $subjective_out_of
    ) {
        if ($subjective_out_of <= 0) {
            return '0/0(0.00%)';
        }
        $percentage = round(($subjective_done / $subjective_out_of) * 100, 2);
        return $subjective_done .
            '/' .
            $subjective_out_of .
            '(' .
            $percentage .
            '%)';
    }

    private function subjectiveOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['minSubjectiveAssignment']) &&
            $criteria[0]['minSubjectiveAssignment'] != ''
        ) {
            return $criteria[0]['minSubjectiveAssignment'];
        }
    }

    private function get_submission_written_exercise(
        $enrollment_id,
        $student_id,
        $writtenDoneByStudent,
        $writtenOutOf
    ) {
        // CHECK IF BOOTCAMP ENROLLMENT
        $bootcamp_enrollment = Enrollment::where('id', $enrollment_id)->first();
        $writing_course_enrollment = null;
        if ($bootcamp_enrollment->bootcamp_id != null) {
            $bootcamp_id = $bootcamp_enrollment->bootcamp_id;
            $writing_course_enrollment = Enrollment::query()
                ->when(
                    $bootcamp_id,
                    fn (Builder $builder) => $builder->whereRelation(
                        'course',
                        fn (Builder $builder) => $builder->whereRelation(
                            'category',
                            'course_category_id',
                            8
                        )
                    )
                )
                ->where('student_id', $student_id)
                ->where('bootcamp_id', $bootcamp_id)
                ->first();
        }
        if ($writing_course_enrollment) {
            $writing_pass_criteria =
                $writing_course_enrollment->passing_criteria;
            if (isset($writing_pass_criteria)) {
                $writtenOutOf =
                    $this->writtenOutOf($writing_pass_criteria) ?? 0;
                $writtenDoneByStudent = $this->totalWittenExercisesCompleted(
                    $writing_course_enrollment->student_id,
                    $writing_course_enrollment->id,
                    $writing_course_enrollment->bootcamp_id
                );
            } else {
                $writtenOutOf = 0;
                $writtenDoneByStudent = 0;
            }
        }
        if ($writtenOutOf <= 0) {
            return '0/0(0.00%)';
        }
        $percentage = round(($writtenDoneByStudent / $writtenOutOf) * 100, 2);
        return $writtenDoneByStudent .
            '/' .
            $writtenOutOf .
            '(' .
            $percentage .
            '%)';
    }

    private function writtenOutOf($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['totalWrittenAssignment']) &&
            $criteria[0]['totalWrittenAssignment'] != ''
        ) {
            return $criteria[0]['totalWrittenAssignment'];
        }
    }

    private function totalWittenExercisesCompleted(
        $student_id,
        $enrollment_id,
        $bootcamp_id
    ) {
        $data = 0;
        if ($bootcamp_id !== null) {
            $data = app(
                CourseCompletionMasterController::class
            )->getWrittenDoneByStudent(
                $student_id,
                $enrollment_id,
                $bootcamp_id
            );

            return $data;
        }

        $data = app(
            CourseCompletionMasterController::class
        )->getWrittenDoneByStudent($student_id, $enrollment_id);

        return $data;
    }

    private function getCompleted($completed, $mcq_completed, $passing_criteria)
    {
        if (!is_null($passing_criteria)) {
            $passing_criteria_decode = json_decode($passing_criteria);
            $passing_criteria = $passing_criteria_decode[0]->lms_mcq ?? 'N';
        } else {
            $passing_criteria = 'N';
        }

        if (
            $completed == 1 &&
            $mcq_completed == 0 &&
            ($passing_criteria == 1 || $passing_criteria == 'Y')
        ) {
            return 'Student has completed pass criteria,Check LMS MCQ status & Confirm';
        } elseif (
            $completed == 1 &&
            $mcq_completed == 1 &&
            ($passing_criteria == 1 || $passing_criteria == 'Y')
        ) {
            return 'Completed';
        } elseif (
            $completed == 1 &&
            $mcq_completed == 0 &&
            ($passing_criteria == 0 || $passing_criteria == 'N')
        ) {
            return 'Completed';
        } else {
            return 'Not Completed';
        }
    }

    private function moreTips(
        $enrollment_id,
        $student_id,
        $bootcamp_id,
        $subjectiveDoneByStudent,
        $writtenDoneByStudent,
        $subjectiveOutOf,
        $writtenOutOf,
        $subjectivePassingPercent,
        $writtenPassingPercent,
        $subjectivePassingCriteria,
        $writtenePassingCriteria,
        $totalGotPercent,
        $totalPassPercent
    ) {
        // CHECK IF BOOTCAMP ENROLLMENT
        $bootcamp_enrollment = Enrollment::where('id', $enrollment_id)->first();
        $writing_course_enrollment = null;
        if ($bootcamp_enrollment->bootcamp_id != null) {
            $bootcamp_id = $bootcamp_enrollment->bootcamp_id;
            $writing_course_enrollment = Enrollment::query()
                ->when(
                    $bootcamp_id,
                    fn (Builder $builder) => $builder->whereRelation(
                        'course',
                        fn (Builder $builder) => $builder->whereRelation(
                            'category',
                            'course_category_id',
                            8
                        )
                    )
                )
                ->where('student_id', $student_id)
                ->where('bootcamp_id', $bootcamp_id)
                ->first();
        }
        if ($writing_course_enrollment) {
            $writing_pass_criteria =
                $writing_course_enrollment->passing_criteria;
            if (isset($writing_pass_criteria)) {
                $writtenOutOf =
                    $this->writtenOutOf($writing_pass_criteria) ?? 0;
                $writtenDoneByStudent = $this->totalWittenExercisesCompleted(
                    $writing_course_enrollment->student_id,
                    $writing_course_enrollment->id,
                    $writing_course_enrollment->bootcamp_id
                );
                $writtenPassingPercent =
                    $writing_course_enrollment->written_passing_percent ?? 0;
                $writtenePassingCriteria =
                    $this->writtenPassPercent($writing_pass_criteria) ?? 0;
                $totalGotPercent = $this->totalGotPercent(
                    $subjectivePassingPercent,
                    $writing_course_enrollment->written_passing_percent
                );
            } else {
                $writtenOutOf = null;
                $writtenDoneByStudent = null;
                $writtenPassingPercent = null;
                $writtenePassingCriteria = null;
            }
        }
        $data = '';

        if ($subjectiveOutOf > 0) {
            $data .=
                'Subjective exercises completed ' .
                $subjectiveDoneByStudent .
                '. Where as the passing criteria need to submit ' .
                $subjectiveOutOf .
                '<br>';
            $data .=
                'Current percentage of total score is ' .
                $subjectivePassingPercent .
                '% where as the passing criteria is ' .
                $subjectivePassingCriteria .
                '%.<br>';
        }

        if ($writtenOutOf > 0) {
            $data .=
                'Written exercise completed ' .
                $writtenDoneByStudent .
                '. Where as the passing criteria need to submit ' .
                $writtenOutOf .
                '<br>';
            $data .=
                'Current percentage of written score is ' .
                $writtenPassingPercent .
                '% where as the passing criteria is ' .
                $writtenePassingCriteria .
                '%.<br>';
        }

        if ($writtenOutOf > 0 && $subjectiveOutOf > 0) {
            $data .=
                'Current percentage of total score is ' .
                $totalGotPercent .
                '% where as the passing criteria is ' .
                $totalPassPercent .
                '%';
        }

        return $data;
    }

    private function writtenPassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['wittenPassPercent']) &&
            $criteria[0]['wittenPassPercent'] != ''
        ) {
            return $criteria[0]['wittenPassPercent'];
        }
    }

    private function totalGotPercent($subjective = 0, $written = 0)
    {
        if ($subjective > 0 && $written <= 0) {
            return $subjective;
        }
        if ($subjective <= 0 && $written > 0) {
            return $written;
        }
        return ($subjective + $written) / 2;
    }

    private function PassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['subjectivePassPercent']) &&
            $criteria[0]['subjectivePassPercent'] != ''
        ) {
            return $criteria[0]['subjectivePassPercent'];
        }
    }

    private function totalPassPercent($passing_criteria)
    {
        $criteria = json_decode($passing_criteria, true);
        if (
            isset($criteria[0]['minTotalPassPercent']) &&
            $criteria[0]['minTotalPassPercent'] != ''
        ) {
            return $criteria[0]['minTotalPassPercent'];
        }
    }
}
