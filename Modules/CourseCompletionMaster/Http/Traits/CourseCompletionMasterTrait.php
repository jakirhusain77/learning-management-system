<?php

namespace Modules\CourseCompletionMaster\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel;
use Modules\Course\Entities\Course;
use Modules\CourseCategoryCriteria\Repositories\Interfaces\CourseCategoryCriteriaRepositoryInterface;
use Modules\CourseCompletionMaster\Emails\CourseCompletionEmail;
use Modules\CourseCompletionMaster\Http\Requests\SendEmailRequest;
use Modules\CourseCompletionMaster\Jobs\CourseCompletionMasterCSVExport;
use Modules\CourseCompletionMaster\Repositories\Interfaces\CourseCompletionMasterRepositoryInterface;
use Modules\CourseCriteria\Repositories\Interfaces\CourseCriteriaRepositoryInterface;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\Webhook\Events\WebhookTriggered;
use PDF;

trait CourseCompletionMasterTrait
{
    private Excel $excel;
    private CourseCompletionMasterRepositoryInterface $courseCompletionMasterRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private CourseCategoryCriteriaRepositoryInterface $courseCategoryCriteriaRepo;
    private CourseCriteriaRepositoryInterface $courseCriteriaRepo;

    public function __construct(
        CourseCategoryCriteriaRepositoryInterface $courseCategoryCriteriaRepo,
        CourseCompletionMasterRepositoryInterface $courseCompletionMasterRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        CourseCriteriaRepositoryInterface $courseCriteriaRepo,
        Excel $excel
    ) {
        $this->excel = $excel;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->courseCompletionMasterRepo = $courseCompletionMasterRepo;
        $this->courseCategoryCriteriaRepo = $courseCategoryCriteriaRepo;
        $this->courseCriteriaRepo = $courseCriteriaRepo;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->courseCompletionMasterRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->courseCompletionMasterRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->courseCompletionMasterRepo->allWithSearchCountWithPreviousPageCursor(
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

   public function getWrittenDoneByStudent($student_id, $enrollment_id = null, $bootcamp_id = null)
    {
        return $bootcamp_id
            ? $this->courseCompletionMasterRepo->getBootcampWrittenCount($bootcamp_id, $enrollment_id, $student_id)
            : ($enrollment_id
                ? $this->courseCompletionMasterRepo->getEnrollmentWrittenCount($enrollment_id, $student_id)
                : 0);
    }


    public function getSubjectiDoneByStudent($student_id, $enrollment_id = null)
    {
        if ($enrollment_id) {
            return $this->courseCompletionMasterRepo->getEnrollmentSubjectiveCount(
                $enrollment_id,
                $student_id
            );
        }
        return 0;
    }

    /**
     * @return JsonResponse
     */
    public function export(): JsonResponse
    {
        $request = request();
        CourseCompletionMasterCSVExport::dispatch(
            $request?->user(),
            $request?->all()
        )->onQueue('default_high');
        return apiResponse(
            '',
            'Course Completion Master Csv file exporting started',
            'success'
        );
    }

    /**
     * @param Enrollment $enrollment
     * @return mixed
     */
    public function marksheetCalculation(Enrollment $enrollment): mixed
    {
        $assignment_ids = [];
        $obtained_marks_Subjective = [];
        $obtained_marks_written = [];
        //        $bootcampCriteria = new stdClass();
        //
        //        $bootcampCriteria->no_writing_assignments = 10;

        //        return $bootcampCriteria->no_writing_assignments;

        $criteria = json_decode($enrollment->passing_criteria);

        if ($criteria == null) {
            return apiResponse([], 'No criteria found', 403);
        }

        $minSub = $criteria[0]->minSubjectiveAssignment;

        $assignment = $enrollment->studentAssignments;

        foreach ($assignment as $val) {
            $assignment_ids[] = $val['id'];
        }
        $resultsSubjective = $this->courseCompletionMasterRepo->getSubjectiveResults(
            $assignment_ids
        );
        foreach ($resultsSubjective as $result) {
            $obtained_marks_Subjective[] = $result['obtain_marks'];
        }
        // ORDER THE MARKS AS DESCENDING
        rsort($obtained_marks_Subjective);

        /** THIS BELOW PART WILL OPEN WHEN BOOTCAMP IS RIGHTLY IMPLEMENTED: Mayukh(06.05.22) */

        /** Checking if Enroll Belongs to Bootcamp */
        if ($enrollment->bootcamp_id) {
            $totalSubScore =
                array_sum(
                    array_slice($obtained_marks_Subjective, 0, $minSub)
                ) ?? 0;
            $totalWriScore = 0;

            $course_type = Course::query()
                ->where('id', $enrollment->course_id)
                ->where('course_type', Course::BOOTCAMP_COURSE)
                ->count();

            if ($course_type) {
                $bootcampCriteria = $this->courseCriteriaRepo->find(
                    'course_id',
                    $enrollment->course_id
                );

                if ($bootcampCriteria) {
                    $minWri = $bootcampCriteria->no_writing_assignments;
                    $resultsWritten = $this->courseCompletionMasterRepo->getBootcampWrittenResults(
                        $assignment_ids
                    );
                    foreach ($resultsWritten as $result) {
                        $obtained_marks_written[] = $result['obtain_marks'];
                    }

                    $totalWriScore = array_sum($obtained_marks_written) ?? 0;

                    $writtenTotalMarks =
                        $bootcampCriteria->no_writing_assignments *
                        $bootcampCriteria->writing_assignments_marks;

                    $totalScore = $totalSubScore + $totalWriScore;
                    $countSubs = count($obtained_marks_Subjective);
                    $countWris = count($obtained_marks_written);

                    if ($criteria[0]->subTotalMarksForPass) {
                        $criteria[0]->subjectiveTotalMark =
                            $criteria[0]->subTotalMarksForPass;
                    }

                    if (
                        $countWris >= $minWri &&
                        $countSubs >= $minSub &&
                        ($totalWriScore * 100) / $writtenTotalMarks >=
                            $bootcampCriteria->pass_marks_needed_percent &&
                        ($totalSubScore * 100) /
                            $criteria[0]->subjectiveTotalMark >=
                            $criteria[0]->subjectivePassPercent
                    ) {
                        $complete = 1;
                    } else {
                        $complete = 0;
                    }

                    $percent =
                        ($totalScore * 100) /
                        ($criteria[0]->subjectiveTotalMark +
                            $writtenTotalMarks);

                    $subPassPercent =
                        ($totalScore * 100) / $criteria[0]->subjectiveTotalMark;
                    $wriPassPercent =
                        ($totalWriScore * 100) / $writtenTotalMarks;

                    if ($complete == 1) {
                        if (is_null($enrollment->completed_at)) {
                            $update = $this->enrollmentRepo->update(
                                $enrollment->id,
                                [
                                    'completed_at' => date('Y-m-d H:i:s')
                                ]
                            );
                        }
                    }

                    $update = $this->enrollmentRepo->update($enrollment->id, [
                        'current_percent' =>
                            is_numeric($percent) && $percent >= 0
                                ? $percent
                                : 0,
                        'subjective_passing_percent' =>
                            is_numeric($subPassPercent) && $subPassPercent >= 0
                                ? $subPassPercent
                                : 0,
                        'written_passing_percent' =>
                            is_numeric($wriPassPercent) && $wriPassPercent >= 0
                                ? $wriPassPercent
                                : 0,
                        'completed' => $complete,
                        'is_passing_condition_added' => 1
                    ]);

                    return $update;
                }
            }

            $totalScore = $totalSubScore;
            $countSubs = count($obtained_marks_Subjective);

            if ($criteria[0]->subTotalMarksForPass) {
                $criteria[0]->subjectiveTotalMark =
                    $criteria[0]->subTotalMarksForPass;
            }

            if (
                $countSubs >= $minSub &&
                ($criteria[0]->subjectiveTotalMark != 0 &&
                    ($totalSubScore * 100) /
                        $criteria[0]->subjectiveTotalMark >=
                        $criteria[0]->subjectivePassPercent)
            ) {
                $complete = 1;
            } else {
                $complete = 0;
            }

            $percent = $criteria[0]->subjectiveTotalMark != 0 ? (($totalScore * 100) / $criteria[0]->subjectiveTotalMark) : null;

            $subPassPercent = $criteria[0]->subjectiveTotalMark != 0 ? (($totalScore * 100) / $criteria[0]->subjectiveTotalMark) : null;

            if ($complete == 1) {
                if (is_null($enrollment->completed_at)) {
                    $update = $this->enrollmentRepo->update($enrollment->id, [
                        'completed_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            $update = $this->enrollmentRepo->update($enrollment->id, [
                'current_percent' =>
                    is_numeric($percent) && $percent >= 0 ? $percent : 0,
                'subjective_passing_percent' =>
                    is_numeric($subPassPercent) && $subPassPercent >= 0
                        ? $subPassPercent
                        : 0,
                'written_passing_percent' => 0,
                'completed' => $complete,
                'is_passing_condition_added' => 1
            ]);

            return $update;
        }

        /** Checkig if Normal Enrollment */
        if (
            $enrollment->passing_criteria != null ||
            $enrollment->passing_criteria != ''
        ) {
            $minWri = $criteria[0]->totalWrittenAssignment;

            $totalSubScore =
                array_sum(
                    count($obtained_marks_Subjective) > $minWri
                        ? array_slice($obtained_marks_Subjective, 0, $minSub)
                        : $obtained_marks_Subjective
                ) ?? 0;

            if ($minWri) {
                $resultsWritten = $this->courseCompletionMasterRepo->getWrittenResults(
                    $assignment_ids
                );
                foreach ($resultsWritten as $result) {
                    $obtained_marks_written[] = $result['obtain_marks'];
                }
                // ORDER THE MARKS AS DESCENDING
                rsort($obtained_marks_written);

                $totalWriScore = array_sum(
                    count($obtained_marks_written) > $minWri
                        ? array_slice($obtained_marks_written, 0, $minWri)
                        : $obtained_marks_written
                );
            } else {
                $minWri = 0;
                $totalWriScore = 0;
            }

            $totalScore = $totalSubScore + $totalWriScore;
            $countSubs = count($obtained_marks_Subjective);
            $countWris = count($obtained_marks_written);

            if ($criteria[0]->subTotalMarksForPass) {
                $criteria[0]->subjectiveTotalMark =
                    $criteria[0]->subTotalMarksForPass;
            }

            if ($minWri) {
                if (
                    $countWris >= $minWri &&
                    $countSubs >= $minSub &&
                    ($criteria[0]->writtenTotalMarks != 0 &&
                        ($totalWriScore * 100) /
                            $criteria[0]->writtenTotalMarks >=
                            $criteria[0]->wittenPassPercent) &&
                    ($criteria[0]->subjectiveTotalMark != 0 &&
                        ($totalSubScore * 100) /
                            $criteria[0]->subjectiveTotalMark >=
                            $criteria[0]->subjectivePassPercent)
                ) {
                    if (
                        ($totalScore * 100) / $criteria[0]->totalMarks >=
                        $criteria[0]->minTotalPassPercent
                    ) {
                        $complete = 1;
                    } else {
                        $complete = 0;
                    }
                } else {
                    $complete = 0;
                }
                $writotalPercent = $criteria[0]->writtenTotalMarks
                    ? ($totalWriScore * 100) / $criteria[0]->writtenTotalMarks
                    : 0;
            } else {
                if (
                    $countSubs >= $minSub &&
                    ($criteria[0]->subjectiveTotalMark != 0 &&
                        ($totalSubScore * 100) /
                            $criteria[0]->subjectiveTotalMark >=
                            $criteria[0]->subjectivePassPercent)
                ) {
                    if (
                        ($totalScore * 100) / $criteria[0]->totalMarks >=
                        $criteria[0]->minTotalPassPercent
                    ) {
                        $complete = 1;
                    } else {
                        $complete = 0;
                    }
                } else {
                    $complete = 0;
                }
                $writotalPercent = 0;
            }
            $percent =
                $criteria[0]->totalMarks != 0
                    ? ($totalScore * 100) / $criteria[0]->totalMarks
                    : 0;

            $subPassPercent =
                $criteria[0]->subjectiveTotalMark != 0
                    ? ($totalSubScore * 100) / $criteria[0]->subjectiveTotalMark
                    : 0;

            if ($complete == 1) {
                if (is_null($enrollment->completed_at)) {
                    $update = $this->enrollmentRepo->update($enrollment->id, [
                        'completed_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }

            $update = $this->enrollmentRepo->update($enrollment->id, [
                'current_percent' =>
                    is_numeric($percent) && $percent >= 0 ? $percent : 0,
                'subjective_passing_percent' =>
                    is_numeric($subPassPercent) && $subPassPercent >= 0
                        ? $subPassPercent
                        : 0,
                'written_passing_percent' =>
                    is_numeric($writotalPercent) && $writotalPercent >= 0
                        ? $writotalPercent
                        : 0,
                'completed' => $complete,
                'is_passing_condition_added' => 1
            ]);

            return $update;
        }
    }

    public function sendEmail(SendEmailRequest $request, Enrollment $enrollment)
    {
        $bodyData = [
            'name' => $enrollment->student->full_name,
            'course_name' => $enrollment->course->course_name,
            'batch_name' => $enrollment?->batch?->batch_date,
            'enrollment_code' => $enrollment->enrollment_code,
            'student_name' => $enrollment->student->full_name
        ];
        Mail::to($enrollment->student->email)
         ->cc(env('ADMIN_EMAIL_ID'))->queue(
            new CourseCompletionEmail(
                bodyData: $bodyData,
                mailBody: $request->mail_body
            )
        );

        return apiResponse([], 'Email sent to student');
    }

    /**
     * @param Enrollment $enrollment
     * @return mixed
     */
    public function generateCertificate(Enrollment $enrollment): mixed
    {
        // return $enrollment->student;
        $grade = '';
        
        if ($enrollment->current_percent >= 90) {
            $grade = 'A+';
        } elseif ($enrollment->current_percent >= 80 && $enrollment->current_percent <= 89) {
            $grade = 'A';
        } elseif ($enrollment->current_percent >= 70 && $enrollment->current_percent <= 79) {
            $grade = 'B+';
        } elseif ($enrollment->current_percent >= 60 && $enrollment->current_percent <= 69) {
            $grade = 'B';
        } elseif ($enrollment->current_percent >= 50 && $enrollment->current_percent <= 59) {
            $grade = 'C+';
        } elseif ($enrollment->current_percent >= 40 && $enrollment->current_percent <= 49) {
            $grade = 'C';
        }
        


        // $data = [
        //     'CN_number' => 'DEMO-' . rand(10001, 99999),
        //     'full_name' => $enrollment->student->full_name,
        //     'father_name' => $enrollment->student->father_name,
        //     'course' => $enrollment->course->course_name,
        //     'completion_date' => $enrollment->completed_at,
        //     'grade' => $grade,
        //     'gender' => $enrollment->student->gender,
        //     'student_image' => ''
        // ];

        // $fileName = $enrollment->student->id . '_' . time() . '.pdf';

        // $pdf = PDF::loadView('certificate', $data);



        $data = [
            'CN_number' => 'LS-' . rand(10001, 99999),
            'enrollment_code' => $enrollment->enrollment_code,
            'full_name' => $enrollment->student->full_name,
            'course' => $enrollment->course->course_name,
            'completion_date' => $enrollment->completed_at,
            'platform_name' => "LawSikho",
            'date_of_issue' => date('F j, Y'),
            'grade' => $grade,
        ];

        $fileName = $enrollment->student->id . '_' . time() . '.pdf';

        $orientation = 'L';

        $pdf = PDF::loadView('certificate', $data,[],
                [
                'default_font' => 'Inter',
                // 'mode' => 'utf-8',
                'format' => 'A4' . ($orientation == 'L' ? '-L' : ''),
                'orientation' => $orientation,
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
                'margin_header' => 0,
                'margin_footer' => 0,
            ]
        );

        Storage::disk('s3')->put(
            'uploads/enrollments/certificates/' . $fileName,
            $pdf->output()
        );

        $uploaded_file = Storage::disk('s3')->url(
            "uploads/enrollments/certificates/{$fileName}"
        );

        $enrollments = Enrollment::query()
            ->where('id', $enrollment->id)
            ->update([
                'certificate_file' => $uploaded_file,
                'is_certified' => Enrollment::CERTIFIED,
                'certified_by' => auth()->user()->id,
                'certified_datetime' => now()
            ]);

        $this->triggerEventForGenerateCertificate($enrollment->id, 'Certificate.Generate');

        return [
            'data' => [
                'download_file' => $uploaded_file
            ],
            'message' => 'Certificate Generated Successfully',
            'status' => 'success'
        ];
        // return apiResponse([], $uploaded_file);

        // return $pdf->stream($fileName);
    }

    public function getClassDetailsForListing(
        $student_id,
        $course_id,
        $batch_id
    ) {
        $data[
            'total'
        ] = $this->courseCompletionMasterRepo->getTotalClassDetails(
            $student_id,
            $course_id,
            $batch_id
        );
        if ($data['total']) {
            $data[
                'attended'
            ] = $this->courseCompletionMasterRepo->getAttendedClassDetails(
                $student_id,
                $course_id,
                $batch_id
            );
            if ($data['attended']) {
                $data['attendence_persent'] = number_format(
                    ($data['attended'] / $data['total']) * 100,
                    2
                );
            } else {
                $data['attendence_persent'] = '0.00';
            }

            $data[
                'absent'
            ] = $this->courseCompletionMasterRepo->getAbsentClassDetails(
                $student_id,
                $course_id,
                $batch_id
            );
            if ($data['absent']) {
                $data['absence_persent'] = number_format(
                    ($data['absent'] / $data['total']) * 100,
                    2
                );
            } else {
                $data['absence_persent'] = '0.00';
            }

            return $data;
        }

        return null;
    }

    public function removeCertificate(Enrollment $enrollment)
    {
        $enrollment = Enrollment::query()
        ->where('id', $enrollment->id)
        ->update([
            'certificate_file' => null,
            'is_certified' => Enrollment::NOT_CERTIFIED,
            'certified_by' => null,
            'certified_datetime' => null
        ]);

        return apiResponse([], 'Certificate Removed Successfully');
    }

    public function triggerEventForGenerateCertificate($enrollmentId, $event)
    {
        $enrollmentData = Enrollment::with('course', 'student', 'batch')->find($enrollmentId);

        event(new WebhookTriggered($event, [
            'type' => 'ap_enrollment',
            'actionType' => "Certificate Generated",
            'actionDescription' => 'Certificate is generated for course ' . $enrollmentData->course->course_name,
            'student' => $enrollmentData->student,
            'enrollmentId' => $enrollmentId,
            'display_json' => [
                "course_name" => $enrollmentData->course->course_name
            ]
        ]));
    }
}
