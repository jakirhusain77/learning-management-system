<?php

namespace Modules\StudentMyCourses\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Http\Resources\AssignmentCSATFormReasonsResources;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsMappingRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormRepositoryInterface;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Resources\EnrollmentResource;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\Result\Http\Resources\ResultResource;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Resources\StudentAssignmentResource;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\StudentDashboard\Http\Resources\CourseForAssignmentSubmissionResource;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Http\Resources\PackageCourseCountResource;
use Modules\StudentMyCourses\Http\Resources\AllEnrollmentListingResource;
use Modules\StudentMyCourses\Http\Resources\AssignmentsDetailsResource;
use Modules\StudentMyCourses\Http\Resources\GetCourseByIdResource;
use Modules\StudentMyCourses\Http\Resources\PackageCourseEnrollmentResource;
use Modules\StudentMyCourses\Http\Resources\StudentResultPreviewResource;
use Modules\StudentMyCourses\Repositories\Interfaces\StudentMyCoursesRepositoryInterface;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\TopicDocDetail;
use PhpParser\Node\Stmt\Return_;

trait StudentMyCoursesTrait
{
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private StudentAssignmentRepositoryInterface $studentAssignmentRepo;
    private ResultRepositoryInterface $resultRepo;
    private ResultExerciseScoreRepositoryInterface $resultExerciseRepo;
    private PackageRepositoryInterface $packageRepo;
    private StudentMyCoursesRepositoryInterface $studentMyCoursesRepo;
    private AssignmentCSATFormRepositoryInterface $assignmentCSATFormRepo;
    private AssignmentCSATFormReasonsRepositoryInterface $assignmentCSATFormReasonsRepo;
    private AssignmentCSATFormReasonsMappingRepositoryInterface $assignmentCSATFormReasonsMappingRepo;

    public function __construct(
        ResultRepositoryInterface $resultRepo,
        ResultExerciseScoreRepositoryInterface $resultExerciseRepo,
        StudentAssignmentRepositoryInterface $studentAssignmentRepo,
        EnrollmentRepositoryInterface $enrollmentRepo,
        StudentMyCoursesRepositoryInterface $studentMyCoursesRepo,
        AssignmentCSATFormRepositoryInterface $assignmentCSATFormRepo,
        AssignmentCSATFormReasonsRepositoryInterface $assignmentCSATFormReasonsRepo,
        AssignmentCSATFormReasonsMappingRepositoryInterface $assignmentCSATFormReasonsMappingRepo,
        PackageRepositoryInterface $packageRepo
    ) {
        $this->enrollmentRepo = $enrollmentRepo;
        $this->resultRepo = $resultRepo;
        $this->studentMyCoursesRepo = $studentMyCoursesRepo;
        $this->assignmentCSATFormRepo = $assignmentCSATFormRepo;
        $this->assignmentCSATFormReasonsRepo = $assignmentCSATFormReasonsRepo;
        $this->assignmentCSATFormReasonsMappingRepo = $assignmentCSATFormReasonsMappingRepo;
        $this->packageRepo = $packageRepo;
        $this->studentAssignmentRepo = $studentAssignmentRepo;
        $this->resultExerciseRepo = $resultExerciseRepo;
    }

    public function getCourseById(Enrollment $enrollment)
    {
        $data = null;
        $data = GetCourseByIdResource::make($enrollment);

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data
        ];

        if ($data == null) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'No course found'
            ];
        }
        return $res;
    }

    public function addVideoRating()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $data['assignment_id'] = Assignment::query()
            ->WhereRelation(
                'studentAssignments',
                'id',
                $input['student_assignment_id']
            )
            ->first(['id']);

        $data['topic_doc_details'] = TopicDocDetail::query()
            ->where('topic_id', $input['topicId'])
            ->where('link', 'LIKE', $input['videoUrl'])
            ->first('id');

        $videoRating = new StudentAssignmentVideoMapping();

        $videoRating->student_id = auth()->user()->id;
        $videoRating->topic_doc_details_id = $data['topic_doc_details']['id'];
        $videoRating->assignment_id = $data['assignment_id']['id'];
        $videoRating->comment = $input['comment'];
        $videoRating->rating = $input['ratingId'];
        $videoRating->created_at = date('Y-m-d H:i:s');

        $videoRating->save();

        if ($videoRating->id) {
            return [
                'status' => 1,
                'error' => null
            ];
        } else {
            return [
                'status' => 1,
                'error' => 'Failed to process!Please try again later'
            ];
        }

        return [
            'status' => 1,
            'error' => 'Some Error Occurred..'
        ];
    }

    public function addResultVideoRating()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $videoRating = new StudentResultVideoMapping();

        $videoRating->student_id = auth()->user()->id;
        $videoRating->evaluator_id = $input['evaluator_id'];
        $videoRating->assignment_id = $input['assign_id'];
        $videoRating->course_id = $input['courseId'];
        $videoRating->result_id = $input['id'];
        $videoRating->comment = $input['comment'];
        $videoRating->rating_value = $input['ratingId'];
        $videoRating->created_at = date('Y-m-d H:i:s');

        $videoRating->save();

        // if ($videoRating->id) {
        //     if ($input['ratingId'] < 5) {
        //         $sendMail = $this->sendMailFrLowRating($userName, $courseID, $assignId, $evaluatorId, $rating, $comment, $resultId, $topic);
        //     }
        //     return true;
        // } else {
        //     return false;
        // }

        if ($videoRating->id) {
            return [
                'status' => 1,
            ];
        } else {
            return [
                'status' => 1,
                'error' => 'Failed to process!Please try again later'
            ];
        }
    }

    /** This Is dummy for checking Main code need to be done ass soon as possible */
    public function getCourseCriteria(Enrollment $enrollment)
    {
        $data = [
            'bootcampPlag' => 'N',
            'min_sub_exe' => '12',
            'min_wri_exe' => '5',
            'weeckly' => 0,
            'written' => 1
        ];

        $res = [
            'status' => 1,
            'data' => $data,
            'error' => null
        ];

        return $res;
    }

    public function getAllEnrollments()
    {
        $data = AllEnrollmentListingResource::collection(
            $this->studentMyCoursesRepo->getAllEnrollments(auth()->user()->id)
        );
        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data
        ];

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Enrollment not found'
            ];
        }
        return $res;
    }

    public function exerciseCalculation($enrollment_id)
    {
        $data[
            'total_writing_assignment'
        ] = $this->studentMyCoursesRepo->getTotalWrittenExercise(
            $enrollment_id
        );
        $data[
            'total_submitted_writing_assignment'
        ] = $this->studentMyCoursesRepo->getSubmittedWrittenExercise(
            $enrollment_id
        );

        $data[
            'total_weekly_assignment'
        ] = $this->studentMyCoursesRepo->getTotalSubjectiveExercise(
            $enrollment_id
        );
        $data[
            'total_submitted_weekly_assignment'
        ] = $this->studentMyCoursesRepo->getSubmittedSubjectiveExercise(
            $enrollment_id
        );
        /*********************************************************/

        $noOfAssignment =
            $data['total_writing_assignment'] +
            $data['total_weekly_assignment'];
        $noOfAssignmentSubmit =
            $data['total_submitted_weekly_assignment'] +
            $data['total_submitted_writing_assignment'];
        $data['given_assignment'] = $noOfAssignment;
        $data['submit_assignment'] = $noOfAssignmentSubmit;
        $calPer = 0;
        if ($noOfAssignment > 0 && $noOfAssignmentSubmit > 0) {
            $calPer = ($noOfAssignmentSubmit / $noOfAssignment) * 100;
        }
        $data['submit_percentage'] = number_format($calPer, 2);

        return $data;
    }

    public function getEnrollmentRelatedToPackage()
    {
        $data = PackageCourseCountResource::collection(
            $this->studentMyCoursesRepo->getAllPackageEnrollments(
                auth()->user()->id
            )
        );

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data
        ];

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Package Enrollment not found'
            ];
        }
        return $res;
    }

    public function getPackageEnrollments($package_id)
    {
        $data = PackageCourseEnrollmentResource::collection(
            $this->studentMyCoursesRepo->getPackageCourseMapping($package_id)
        );

        $package = $this->packageRepo->findById($package_id);

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data,
            'package_name' => $package['name']
        ];

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Package Enrollment not found',
                'package_name' => $package['name']
            ];
        }
        return $res;
    }

    public function getEnrollmentCode($package_id, $course_id)
    {
        $data = Enrollment::query()
            ->where('package_id', $package_id)
            ->where('course_id', $course_id)
            ->where('student_id', auth()->user()->id)
            ->first('enrollment_code');

        return $data['enrollment_code'] ?? null;
    }

    public function getCount($package_id, $course_id)
    {
        $enrollment = $this->studentMyCoursesRepo->getSprcificPackageEnrollments(
            auth()->user()->id,
            $package_id
        );

        if (count($enrollment)) {
            $courseExpiryDate = $enrollment[0]['course_expiry_date'];

            $data['totalAssignment'] = Assignment::query()
                ->where('course_id', $course_id)
                ->where('created_at', '<=', $courseExpiryDate)
                ->where('status', Assignment::STATUS_ACTIVE)
                ->count();

            $data['totalWriAssignment'] = Assignment::query()
                ->where('course_id', $course_id)
                ->where('created_at', '<=', $courseExpiryDate)
                ->where('assignment_type', Assignment::TYPE_WRITTEN)
                ->where('status', Assignment::STATUS_ACTIVE)
                ->count();
            $data['totalSubAssignment'] = Assignment::query()
                ->where('course_id', $course_id)
                ->where('created_at', '<=', $courseExpiryDate)
                ->where('assignment_type', Assignment::TYPE_SUBJECTIVE)
                ->where('status', Assignment::STATUS_ACTIVE)
                ->count();
        } else {
            $data['totalAssignment'] = $data['count'][
                'totalWriAssignment'
            ] = $data['count']['totalSubAssignment'] = 0;
        }

        return $data;
    }

    public function getAssignmentsRelatedToEnrollment(Enrollment $enrollment)
    {
        $data = AssignmentsDetailsResource::collection(
            $this->studentMyCoursesRepo->getAllAsignments($enrollment->id)
        );

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data
        ];

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Assignments not found'
            ];
        }
        return $res;
    }

    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getCSATFormReason($parent_id): mixed
    {
        $parent =
            $parent_id == 1 || $parent_id == 2
                ? 1
                : ($parent_id == 4 || $parent_id == 5
                    ? 14
                    : 8);

        $res['data'] = AssignmentCSATFormReasons::query()
            ->select('id', 'question as resp')
            ->where('parent_id', $parent)
            ->get();

        $res['question'][] = AssignmentCSATFormReasons::query()
            ->where('id', $parent)
            ->first();
        $res['error'] = null;
        $res['status'] = 1;
        return $res;
    }

    /**
     * Display a listing of the resource.
     * @return mixed
     */
    public function getEvaluatorCSATFormReason($parent_id): mixed
    {
        $parent =
            $parent_id == 1 || $parent_id == 2
                ? 1
                : ($parent_id == 4 || $parent_id == 5
                    ? 17
                    : 12);

        $res['data'] = EvaluatorCSATFormReason::query()
            ->select('id', 'question as resp')
            ->where('parent_id', $parent)
            ->get();

        $res['question'][] = EvaluatorCSATFormReason::query()
            ->where('id', $parent)
            ->first();
        $res['error'] = null;
        $res['status'] = 1;
        return $res;
    }

    public function submitAssignment(
        Request $request,
        StudentAssignment $studentAssignment
    ) {
        if (
            $studentAssignment->status === StudentAssignment::STATUS_SUBMITTED
        ) {
            return [
                'error' => 'Can not submit an already submitted assignment',
                'status' => 1
            ];
        }

        $passign_criteria = json_decode(
            $studentAssignment->enrollment->passing_criteria
        );

        $countEnroll = $countPackage = 0;
        $data['plag'] = null;

        if ($request->enrollment_id) {
            $countEnroll = $this->assignmentCSATFormRepo->checkIfDuplicate(
                auth()->user()->id,
                $studentAssignment->assignment->id,
                $request->enrollment_id
            );
        }
        //Checking If CSAT already exists using 'package_id'
        if ($request->package_id) {
            $countPackage = $this->assignmentCSATFormRepo->checkIfDuplicate(
                auth()->user()->id,
                $studentAssignment->assignment->id,
                null,
                $request->package_id
            );
        }
        if ($countEnroll == 0 && $countPackage == 0) {
            //Store data in assignment_csat_form Table
            $csatData = DB::transaction(function () use ($request) {
                $csat = $this->assignmentCSATFormRepo->create([
                    'student_id' => auth()->user()->id, //needs to be dynamic
                    'enrollment_id' => $request->enrollid ?? null,
                    'assignment_id' => $request->assign_id,
                    'package_id' => $request->package_id ?? null,
                    'course_id' => $request->course_id,
                    'batch_id' => $request->batch_id,
                    'rating' => $request->rating,
                    'comment' => $request->desc ?? null
                ]);

                foreach (explode(',', $request->selectedOrderIds) as $val) {
                    $this->assignmentCSATFormReasonsMappingRepo->create([
                        'csat_id' => $csat->id,
                        'reason_id' => $val
                    ]);
                }
            });
        }
        if ($_FILES['uploadfile']['name'] != '') {
            if ($_FILES['uploadfile']['size'] > 10000000) {
                $status = 1;
                $res = [
                    'status' => $status,
                    'error' => 'Not success! File size more than 10mb',
                    'message' => ''
                ];
            }

            $studentAssignment
                ->addMediaFromRequest('uploadfile')
                ->toMediaCollection('student_assignments', 's3');
            $newMedia =
                count(
                    $studentAssignment->fresh()?->getMedia(
                        'student_assignments'
                    )
                ) - 1;

            $data['fileData']['client_name'] = $_FILES['uploadfile']['name'];
            // $data['fileData']['file_ext'] = $_FILES['uploadfile']['name'];

            $data['fileData']['file_name'] = $_FILES['uploadfile']['name'];

            $data['fileData']['file_path'] = $studentAssignment->fresh()
                ?->getMedia('student_assignments')[$newMedia]?->getUrl();

            $data['fileData']['file_size'] = $_FILES['uploadfile']['size'];

            $data['fileData']['file_type'] = $_FILES['uploadfile']['type'];

            $data['fileData']['full_path'] = $studentAssignment->fresh()
                ?->getMedia('student_assignments')[$newMedia]?->getUrl();

            $data['fileData']['orig_name'] = $_FILES['uploadfile']['name'];

            $data['fileData']['raw_name'] = $_FILES['uploadfile']['name'];

            $submit = DB::transaction(function () use (
                $studentAssignment,
                $newMedia,
                $passign_criteria
            ) {
                $plag = null;
                if ($studentAssignment->assignment['plagiarism'] == 1) {
                    //Unicheck Related code will go here. for now coding with static data : Mayukh
                    $uniCheckResult = 1; //static data
                    if ($uniCheckResult == 1) {
                        $plag['msg'] = 'success';
                        $plag['status'] = 1;

                        $pragPer = $uniCheckResult['pragPar'] ?? null;
                        $pragReference =
                            $uniCheckResult['pragref_file'] ?? null;
                        $unicheck_details =
                            $uniCheckResult['unicheck_details'] ?? null;
                        $unicheck_file_details =
                            $uniCheckResult['unicheck_file_details'] ?? null;
                        $unicheck_check_details =
                            $uniCheckResult['unicheck_check_details'] ?? null;

                        $postArr1 = [
                            'student_id' => auth()->user()->id,
                            'assignment_id' => $studentAssignment->id,
                            'plagiarism_result' => $pragPer,
                            'plagiarism_result_file' => $pragReference,
                            'submitted_date' => date('Y-m-d H:i:s', time()),
                            'submitted_file' => $studentAssignment->fresh()
                                ?->getMedia('student_assignments')[$newMedia]
                                ?->getUrl(),
                            'unicheck_details' => $unicheck_details,
                            'unicheck_file_details' => $unicheck_file_details,
                            'unicheck_check_details' => $unicheck_check_details,
                            'is_email_sent' => 0,
                            'status' => Result::ACTIVE,
                            'evaluator_id' =>
                                $studentAssignment->enrollment->course[
                                    'default_evaluator_id'
                                ], //02-04-2020
                            'bootcamp_id' =>
                                $studentAssignment->enrollment['bootcamp_id']
                        ];

                        $result = $this->resultRepo->create($postArr1);
                    }
                    // elseif ($uniCheckResult == 2) {
                    //     // $msg = $resValUnicheck['msg'];
                    //     // $stuMsg = $resValUnicheck['msgFrStudent'];
                    //     // $fileNamewthExtnsn = $resValUnicheck['fileName'];
                    //     // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                    //     $res = [
                    //         'status' => 1,
                    //         'msg' => '$stuMsg'
                    //     ];
                    // } else {
                    //     // $msg = $resValUnicheck['msg'];
                    //     // $fileNamewthExtnsn = $resValUnicheck['fileName'];
                    //     // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                    //     $res = [
                    //         'status' => 1,
                    //         'msg' => 'some technical issue occured. Please try after some time!'
                    //     ];
                    // }
                } else {
                    $postArr1 = [
                        'student_id' => auth()->user()->id,
                        'assignment_id' => $studentAssignment->id,
                        'submitted_date' => date('Y-m-d H:i:s', time()),
                        'submitted_file' => $studentAssignment->fresh()
                            ?->getMedia('student_assignments')[$newMedia]
                            ?->getUrl(),
                        'is_email_sent' => 0,
                        'status' => Result::ACTIVE,
                        'evaluator_id' =>
                            $studentAssignment->enrollment->course[
                                'default_evaluator_id'
                            ], //02-04-2020
                        'bootcamp_id' =>
                            $studentAssignment->enrollment['bootcamp_id']
                    ];
                    $result = $this->resultRepo->create($postArr1);
                }

                if ($passign_criteria) {
                    if (
                        $studentAssignment->assignment->assignment_type ==
                        Assignment::TYPE_SUBJECTIVE
                    ) {
                        for (
                            $i = 0;
                            $i < $studentAssignment->number_of_exercises;
                            $i++
                        ) {
                            $resultScoreArray = [
                                'result_id' => $result->id,
                                'serial_number' => $i + 1,
                                'full_marks' =>
                                    $passign_criteria[0]->perSubMarks
                            ];
                            $this->resultExerciseRepo->create(
                                $resultScoreArray
                            );
                        }
                    }

                    if (
                        $studentAssignment->assignment->assignment_type ==
                        Assignment::TYPE_WRITTEN
                    ) {
                        for (
                            $i = 0;
                            $i < $studentAssignment->number_of_exercises;
                            $i++
                        ) {
                            $resultScoreArray = [
                                'result_id' => $result->id,
                                'serial_number' => $i + 1,
                                'full_marks' =>
                                    $passign_criteria[0]->perWriMarkrs
                            ];
                            $this->resultExerciseRepo->create(
                                $resultScoreArray
                            );
                        }
                    }
                } else {
                    for (
                        $i = 0;
                        $i < $studentAssignment->number_of_exercises;
                        $i++
                    ) {
                        $resultScoreArray = [
                            'result_id' => $result->id,
                            'serial_number' => $i + 1,
                            'full_marks' => 10
                        ];
                        $this->resultExerciseRepo->create($resultScoreArray);
                    }
                }

                if (isset($result)) {
                    $arrUpdateAssignment = [
                        'status' => StudentAssignment::STATUS_SUBMITTED,
                        'submit_counter' =>
                            $studentAssignment->submit_counter - 1,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    $this->studentAssignmentRepo->update(
                        $studentAssignment->id,
                        $arrUpdateAssignment
                    );
                }

                return $plag;
            });
            $data['plag'] = $submit;

            return $res = [
                'data' => $data,
                'status' => 1
            ];
        }
    }

    public function getResultPreview($assignment_id)
    {
        $data = StudentResultPreviewResource::collection(
            $this->studentMyCoursesRepo->getResultPreview(
                auth()->user()->id,
                $assignment_id
            )
        );

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data
        ];

        if (count($data) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Assignments not found'
            ];
        }
        return $res;
    }
}
