<?php

namespace Modules\StudentMyCourses\Http\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsMappingRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormReasonsRepositoryInterface;
use Modules\AssignmentCSAT\Repositories\Interfaces\AssignmentCSATFormRepositoryInterface;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\MockAnswer;
use Modules\Course\Entities\MockQuestion;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReason;
use Modules\Package\Repositories\Interfaces\PackageRepositoryInterface;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;
use Modules\Result\Repositories\Interfaces\ResultRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Repositories\Interfaces\StudentAssignmentRepositoryInterface;
use Modules\StudentDashboard\Http\Resources\PackageCourseCountResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentBootcampResource;
use Modules\StudentFrontendEnrollment\Http\Resources\EnrollmentPackagesResource;
use Modules\StudentMyCourses\Emails\CertificateRequestMail;
use Modules\StudentMyCourses\Http\Resources\AllEnrollmentListingResource;
use Modules\StudentMyCourses\Http\Resources\AssignmentsDetailsResource;
use Modules\StudentMyCourses\Http\Resources\GetCourseByIdResource;
use Modules\StudentMyCourses\Http\Resources\NewAssignmentDetailsResource;
use Modules\StudentMyCourses\Http\Resources\PackageCourseEnrollmentResource;
use Modules\StudentMyCourses\Http\Resources\StandAloneEnrollmentResource;
use Modules\StudentMyCourses\Http\Resources\StudentResultPreviewResource;
use Modules\StudentMyCourses\Repositories\Interfaces\StudentMyCoursesRepositoryInterface;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Entities\TopicDocDetail;
use Modules\Webhook\Events\WebhookTriggered;
use Spatie\Activitylog\Models\Activity;

use function PHPUnit\Framework\isEmpty;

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

    public function getCourseNameById(Course $course)
    {
        $data = $course->course_name;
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
        $videoRating->assignment_id = $input['student_assignment_id'];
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
                'status' => 1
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

    public function all_enrollments()
    {
        $total_result_per_page = 20;

        // Calculate pagination offset
        $offset = request('page') ? ($total_result_per_page * (request('page') - 1)) : 0;

        // Stand-alone course enrollments
        $data = StandAloneEnrollmentResource::collection(
            $this->studentMyCoursesRepo->getStandAloneEnrollments(
                auth()->user()->id,
                $total_result_per_page,
                $offset
            )
        );

        // Package enrollments
        $packageQuery = auth('student')
            ->user()
            ?->enrollments()
            ->where('status', '=', Enrollment::ACTIVE)
            ->where('type', '=', Enrollment::PACKAGE_ENROLLMENT)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function (Builder $query) {
                    $query
                        ->orWhereRelation(
                            'package',
                            'id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->select(['id', 'package_id'])
            ->with([
                'package' => function ($query) {
                    $query->select(['id', 'name'])->withCount('courses');
                }
            ])
            ->groupBy(['package_id']);

        // Bootcamp enrollments
        $bootcampQuery = auth('student')
            ->user()
            ?->enrollments()
            ->where('status', '=', Enrollment::ACTIVE)
            ->where('type', '=', Enrollment::BOOTCAMP_ENROLLMENT)
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($queryy) {
                    $queryy
                        ->where(
                            'bootcamp_id',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'bootcamp_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->select(['id', 'bootcamp_id', 'bootcamp_name', 'student_id'])
            ->groupBy(['bootcamp_id']);

        return [
            'status' => 'success',
            'course' => $data,
            'library' => EnrollmentPackagesResource::collection(
                $packageQuery->paginate(request('rows', 15))
            )->response()->getData()->data,
            'bootcamp' => EnrollmentBootcampResource::collection(
                $bootcampQuery->paginate(request('rows', 15))
            )->response()->getData()->data
        ];
    }



    public function get_all_enrollments()
    {
        $total_result_per_page = 20;
        if (!is_null(request('page'))) {
            $count =
                request('page') * $total_result_per_page -
                $total_result_per_page;
            $offset = $count;
        } else {
            $offset = 0;
        }
        $data = StandAloneEnrollmentResource::collection(
            $this->studentMyCoursesRepo->getStandAloneEnrollments(
                auth()->user()->id,
                $total_result_per_page,
                $offset
            )
        );

        $res = [
            'status' => 'success',
            'data' => $data,
            'meta' => [
                'total' => $this->studentMyCoursesRepo->getStandAloneEnrollmentsCount(
                    auth()->user()->id
                ),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $total_result_per_page
            ]
        ];

        if (count($data) <= 0) {
            $res = [
                'status' => 'error',
                'data' => [],
                'error' => 'Enrollment not found'
            ];
        }
        return $res;
    }

    public function exerciseCalculation($enrollment_id)
    {
        $data['total_writing_assignment'] = $this->studentMyCoursesRepo->getTotalWrittenExercise(
            $enrollment_id
        );
        $data['total_submitted_writing_assignment'] = $this->studentMyCoursesRepo->getSubmittedWrittenExercise(
            $enrollment_id
        );

        $data['total_weekly_assignment'] = $this->studentMyCoursesRepo->getTotalSubjectiveExercise(
            $enrollment_id
        );
        $data['total_submitted_weekly_assignment'] = $this->studentMyCoursesRepo->getSubmittedSubjectiveExercise(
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

    public function getEnrollmentCode($package_id, $course_id, $string = null)
    {
        $data = Enrollment::query()
            ->where('package_id', $package_id)
            ->where('course_id', $course_id)
            ->where('student_id', auth()->user()->id)
            ->first(['enrollment_code', 'id']);

        if ($string == 'code') {
            return $data['enrollment_code'] ?? null;
        }
        if ($string == 'id') {
            return $data['id'] ?? null;
        }

        return null;
    }

    public function getCount($package_id, $course_id)
    {
        $enrollment = $this->studentMyCoursesRepo->getSprcificPackageEnrollments(
            auth()->user()->id,
            $package_id,
            $course_id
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
            $data['totalAssignment'] = $data['totalWriAssignment'] = $data['totalSubAssignment'] = 0;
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

    public function get_assignments_related_to_enrollment(
        Enrollment $enrollment
    ) {
        if ($enrollment->student_id !== auth('student')->user()->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Unauthorized to do this action',
                    'data' => null
                ],
                422
            );
        }
        $total_result_per_page = 100;
        if (!is_null(request('page'))) {
            $count =
                request('page') * $total_result_per_page -
                $total_result_per_page;
            $offset = $count;
        } else {
            $offset = 0;
        }

        $data = NewAssignmentDetailsResource::collection(
            $this->studentMyCoursesRepo->get_assignment_related_to_enrollment(
                $enrollment->id,
                $total_result_per_page,
                $offset,
                relations: [
                    'assignmentCsatForm' => function ($query) {
                        $query->select(['assignment_id', 'rating']);
                    },
                    'results' => function ($query) {
                        $query->latest('id');
                    },
                    'results.resultExerciseScores',
                    'results.courseFeaturedAssignmentMapping',
                    'creator' => fn($builder) => $builder->select([
                        'id',
                        'full_name'
                    ]),
                    'enrollment',
                    'enrollment.course.category',
                    'assignment.topic.docDetail.studentAssignmentVideoMapping',
                    'assignment.topic.courseFeaturedAssignmentMapping.result',
                    'assignment.tags'
                ]
            )
        );

        return response()->json([
            'status' => 'success',
            'data' => $data,
            'meta' => [
                'total' => $this->studentMyCoursesRepo->get_assignment_related_to_enrollment_count(
                    $enrollment->id
                ),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $total_result_per_page,
                'course' => $enrollment->course?->course_name,
                'batch' => $enrollment->batch?->batch_date
            ]
        ]);
    }

    public function rate_note(
        Request $request,
        StudentAssignment $studentAssignment,
        TopicDocDetail $topicDocDetail
    ) {
        $request->validate([
            'rating' => ['required', 'integer'],
            'comment' => ['required', 'string']
        ]);

        $student = auth('student')->user();

        if ($studentAssignment->enrollment->student_id !== $student?->id) {
            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Note rate unsuccessful! Please try again',
                    'data' => null
                ],
                422
            );
        }

        StudentAssignmentVideoMapping::query()->create([
            'student_id' => $student?->id,
            'topic_doc_details_id' => $topicDocDetail->id,
            'assignment_id' => $studentAssignment->id,
            'comment' => $request->has('comment')
                ? $request->input('comment')
                : null,
            'rating' => $request->input('rating')
        ]);

        return [
            'status' => 'success',
            'message' => 'Note rate successful'
        ];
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

    public function checkPlagiarismDetails($check_id)
    {
        $res = [];
        $loopCounter = 0;

        $check_details_response = unicheck_get_check_info($check_id);
        $check_details_data = json_decode(
            $check_details_response->getBody(),
            true
        );

        if (
            isset($check_details_data['check']['progress']) &&
            $check_details_data['check']['progress'] < 1 &&
            $loopCounter < 5
        ) {
            $loopCounter += 1;
            $res = $this->checkPlagiarismDetails($check_id);
        } elseif (isset($check_details_data['check']['progress'])) {
            $res = [
                'progress' => $check_details_data['check']['progress'],
                'similarity' =>
                $check_details_data['check']['report']['similarity'],
                'view_url' =>
                $check_details_data['check']['report']['view_url'],
                'report' => json_encode($check_details_data['check']['report'])
            ];
        }

        return $res;
    }

    public function checkPlagiarism($saved_file_name, $data)
    {
        $file_id = $check_id = null;
        $upload_response = unicheck_file_upload(
            $data['full_path'],
            $data['file_ext'],
            $data['orig_name']
        );
        $upload_data = json_decode($upload_response->getBody(), true);

        if (isset($upload_data['file']['id'])) {
            $file_id = $upload_data['file']['id'];
            $create_check = unicheck_create_check($file_id);
            $check_data = json_decode($create_check->getBody(), true);

            if (isset($check_data['errors']) && !empty($check_data['errors'])) {
                $retVal = [
                    'responseCode' => 2,
                    'msg' => $check_data['errors'],
                    'msgFrStudent' =>
                    'Some technical issue occured. Please try after some time!',
                    'fileName' => $data['orig_name']
                ];
                return $retVal;
            }

            if (isset($check_data['check']['id'])) {
                $check_id = $check_data['check']['id'];
                $check_details_data = $this->checkPlagiarismDetails($check_id);

                if (!empty($check_details_data)) {
                    $progressStatus = $check_details_data['progress'];
                    if ($progressStatus == 1) {
                        $similarity = $check_details_data['similarity'];
                        $viewUrl = $check_details_data['view_url'];
                        $reportDetails = $check_details_data['report'];
                        $retVal = [
                            'responseCode' => 1,
                            'pragPar' => $similarity,
                            'pragref_file' => trim($viewUrl),
                            'unicheck_details' => $reportDetails,
                            'unicheck_file_details' => json_encode(
                                $upload_data
                            ),
                            'unicheck_check_details' => json_encode($check_data)
                        ];
                        return $retVal;
                    } else {
                        //Progress status not equal to 1
                        $retVal = [
                            'responseCode' => 0,
                            'msg' =>
                            'Unable to process! Progress not completed',
                            'fileName' => $data['orig_name']
                        ];
                        return $retVal;
                    }
                } else {
                    //Check if empty check info not found
                    $retVal = [
                        'responseCode' => 0,
                        'msg' =>
                        'Unable to process! Check Information not found',
                        'fileName' => $data['orig_name']
                    ];
                    return $retVal;
                }
            } else {
                //Check id not found
                $retVal = [
                    'responseCode' => 0,
                    'msg' =>
                    'Some technical issue occurred, Please try again later.',
                    'fileName' => $data['orig_name']
                ];
                return $retVal;
            }
        } else {
            //File id not found
            $retVal = [
                'responseCode' => 0,
                'msg' => 'Unable to process! File id not found',
                'fileName' => $data['orig_name']
            ];
            return $retVal;
        }
    }

    public function submitAssignment(
        Request $request,
        StudentAssignment $studentAssignment
    ) {
        $pragData = $studentAssignment
            ->results()
            ->latest()
            ->first('plagiarism_result');
        if (!$pragData) {
            $pragData['plagiarism_result'] = null;
        }
        if (
            $studentAssignment->status ===
            StudentAssignment::STATUS_SUBMITTED &&
            $pragData['plagiarism_result'] < 40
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

        if ($request->enrollid) {
            $countEnroll = $this->assignmentCSATFormRepo->checkIfDuplicate(
                auth()->user()->id,
                $studentAssignment->id,
                $studentAssignment->enrollment_id
            );
        }

        //Checking If CSAT already exists using 'package_id'
        if ($studentAssignment->enrollment->package_id) {
            $countPackage = $this->assignmentCSATFormRepo->checkIfDuplicate(
                auth()->user()->id,
                $studentAssignment->id,
                null,
                $studentAssignment->enrollment->package_id
            );
        }

        if ($countEnroll == 0 && $countPackage == 0) {
            //Store data in assignment_csat_form Table
            $csatData = DB::transaction(function () use (
                $request,
                $studentAssignment
            ) {
                $csat = $this->assignmentCSATFormRepo->create([
                    'student_id' => auth()->user()->id, //needs to be dynamic
                    'enrollment_id' =>
                    $studentAssignment->enrollment_id ?? null,
                    'assignment_id' => $studentAssignment->id,
                    'package_id' =>
                    $studentAssignment->enrollment->package_id ?? null,
                    'course_id' => $studentAssignment->enrollment->course_id,
                    'batch_id' =>
                    $studentAssignment->enrollment->batch_id ?? null,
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

            // $studentAssignment
            //     ->addMediaFromRequest('uploadfile')
            //     ->toMediaCollection('student_assignments', 's3');
            // $newMedia =
            //     count(
            //         $studentAssignment->fresh()?->getMedia(
            //             'student_assignments'
            //         )
            //     ) - 1;

            $file = $request->file('uploadfile');

            $fileName = auth()->id() . '_' . time() . '.' . $file->extension();
            $type = $file->getClientMimeType();
            $size = $file->getSize();
            // return $type;
            // $file->storeAs('uploads', $fileName, 'public');

            $file->storeAs('uploads/assignments/submitted', $fileName, 's3');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $data['file_path'] = Storage::disk('s3')->url(
                'uploads/assignments/submitted/'
            );
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = Storage::disk('s3')->url(
                "uploads/assignments/submitted/{$fileName}"
            );
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;

            $submit = DB::transaction(function () use (
                $studentAssignment,
                $fileName,
                $data,
                $passign_criteria
            ) {
                if ($studentAssignment->assignment['plagiarism'] == 1) {
                    //Unicheck Related code will go here: Mayukh
                    $uniCheckResult = $this->checkPlagiarism($fileName, $data);

                    if ($uniCheckResult['responseCode'] == 1) {
                        $pragPer = $uniCheckResult['pragPar'] ?? null;
                        $pragReference =
                            $uniCheckResult['pragref_file'] ?? null;
                        $unicheck_details =
                            $uniCheckResult['unicheck_details'] ?? null;
                        $unicheck_file_details =
                            $uniCheckResult['unicheck_file_details'] ?? null;
                        $unicheck_check_details =
                            $uniCheckResult['unicheck_check_details'] ?? null;

                        Result::query()
                            ->where('student_id', auth()->user()->id)
                            ->where('assignment_id', $studentAssignment->id)
                            ->update(['latest' => Result::DEACTIVE]);

                        $postArr1 = [
                            'student_id' => auth()->user()->id,
                            'assignment_id' => $studentAssignment->id,
                            'plagiarism_result' => $pragPer,
                            'plagiarism_result_file' => $pragReference,
                            'submitted_date' => date('Y-m-d H:i:s', time()),
                            'submitted_file' => asset(
                                'storage/uploads/' . $fileName
                            ),
                            'unicheck_details' => $unicheck_details,
                            'unicheck_file_details' => $unicheck_file_details,
                            'unicheck_check_details' => $unicheck_check_details,
                            'is_email_sent' => Result::EMAIL_NOT_SENT,
                            'latest' => Result::ACTIVE,
                            // 'status' => Result::ACTIVE,
                            'evaluator_id' =>
                            $studentAssignment->enrollment->course['default_evaluator_id'], //02-04-2020
                            'bootcamp_id' =>
                            $studentAssignment->enrollment['bootcamp_id']
                        ];
                        if ($pragPer && $pragPer >= 40) {
                            $postArr1['status'] = Result::RESUBMIT;
                        } else {
                            $postArr1['status'] = Result::ACTIVE;
                        }

                        $result = $this->resultRepo->create($postArr1);

                        $res = [
                            'status' => 1,
                            'msg' => 'success',
                            'plag' => $uniCheckResult
                        ];
                    } elseif ($uniCheckResult['responseCode'] == 2) {
                        $msg = $uniCheckResult['msg'];
                        $stuMsg = $uniCheckResult['msg'];
                        $fileNamewthExtnsn = $uniCheckResult['fileName'];
                        // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                        $res = [
                            'status' => 2,
                            'msg' => $stuMsg
                        ];
                    } else {
                        $msg = $uniCheckResult['msg'];
                        $fileNamewthExtnsn = $uniCheckResult['fileName'];
                        // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                        $res = [
                            'status' => 2,
                            'msg' =>
                            'some technical issue occured. Please try after some time!'
                        ];
                    }
                } else {
                    Result::query()
                        ->where('student_id', auth()->user()->id)
                        ->where('assignment_id', $studentAssignment->id)
                        ->update(['latest' => Result::DEACTIVE]);
                    $postArr1 = [
                        'student_id' => auth()->user()->id,
                        'assignment_id' => $studentAssignment->id,
                        'submitted_date' => date('Y-m-d H:i:s', time()),
                        'submitted_file' => $fileName,
                        'is_email_sent' => Result::EMAIL_NOT_SENT,
                        'status' => Result::ACTIVE,
                        'latest' => Result::ACTIVE,
                        'evaluator_id' =>
                        $studentAssignment->enrollment->course['default_evaluator_id'], //02-04-2020
                        'bootcamp_id' =>
                        $studentAssignment->enrollment['bootcamp_id']
                    ];
                    $result = $this->resultRepo->create($postArr1);

                    $res = [
                        'status' => 1,
                        'msg' => 'success'
                    ];
                }

                if (isset($result)) {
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
                            $this->resultExerciseRepo->create(
                                $resultScoreArray
                            );
                        }
                    }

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

                return $res;
            });
            $response = $submit;

            if ($response['status'] == 1) {
                return [
                    'status' => 1,
                    'data' => [
                        'fileData' => $data,
                        'plag' => $response
                    ]
                ];
            }

            return [
                'status' => 1,
                'data' => [
                    'fileData' => $data,
                    'plag' => $response
                ],
                'error' => $response['msg']
            ];
        }
    }

    public function assignmentSubmit(
        Request $request,
        StudentAssignment $studentAssignment
    ) {
        $request->validate([
            'attachment' => [
                'required',
                'file',
                'mimes:ppt,pptx,doc,docx,pdf,xls,xlsx'
            ]
        ]);
        $pragData = $studentAssignment
            ->results()
            ->latest()
            ->first('plagiarism_result');
        if (!$pragData) {
            $pragData['plagiarism_result'] = null;
        }
        if (
            $studentAssignment->status ===
            StudentAssignment::STATUS_SUBMITTED &&
            $pragData['plagiarism_result'] < 40
        ) {
            return response(
                [
                    'message' =>
                    'Can not submit an already submitted assignment',
                    'status' => 'error'
                ],
                422
            );
        }

        $passign_criteria = json_decode(
            $studentAssignment->enrollment->passing_criteria
        );

        $countEnroll = $countPackage = 0;


        if ($_FILES['attachment']['name'] != '') {
            if ($_FILES['attachment']['size'] > 10000000) {
                $status = 1;
                $res = [
                    'status' => $status,
                    'error' => 'Not success! File size more than 10mb',
                    'message' => ''
                ];
            }


            $file = $request->file('attachment');

            $fileName = auth()->id() . '_' . time() . '.' . $file->extension();
            $filePath = 'uploads/assignments/submitted';
            $type = $file->getClientMimeType();
            $size = $file->getSize();

            $file->storeAs('uploads/assignments/submitted', $fileName, 's3');

            $data['client_name'] = $file->getClientOriginalName();
            $data['file_ext'] = $file->getClientOriginalExtension();
            $data['file_name'] = $fileName;
            $fileS3Path = Storage::disk('s3')->url($filePath . "/{$fileName}");
            $data['file_path'] = Storage::disk('s3')->url(
                'uploads/assignments/submitted/'
            );
            $data['file_size'] = $file->getSize();
            $data['file_type'] = $file->getClientMimeType();
            $data['full_path'] = Storage::disk('s3')->url(
                "uploads/assignments/submitted/{$fileName}"
            );
            $data['orig_name'] = $file->getClientOriginalName();

            $data['raw_name'] = $fileName;

            $submit = DB::transaction(function () use (
                $fileS3Path,
                $studentAssignment,
                $fileName,
                $data,
                $passign_criteria
            ) {
                $plagiarism = false; // added because unicheck has been removed
                if ($plagiarism) { // Previously it was [ if ($studentAssignment->assignment['plagiarism'] == 1) { ]
                    //Unicheck Related code will go here: Mayukh
                    $uniCheckResult = $this->checkPlagiarism($fileName, $data);

                    if ($uniCheckResult['responseCode'] == 1) {
                        $pragPer = $uniCheckResult['pragPar'] ?? null;
                        $pragReference =
                            $uniCheckResult['pragref_file'] ?? null;
                        $unicheck_details =
                            $uniCheckResult['unicheck_details'] ?? null;
                        $unicheck_file_details =
                            $uniCheckResult['unicheck_file_details'] ?? null;
                        $unicheck_check_details =
                            $uniCheckResult['unicheck_check_details'] ?? null;

                        Result::query()
                            ->where('student_id', auth()->user()->id)
                            ->where('assignment_id', $studentAssignment->id)
                            ->update(['latest' => Result::DEACTIVE]);

                        $postArr1 = [
                            'student_id' => auth()->user()->id,
                            'assignment_id' => $studentAssignment->id,
                            'plagiarism_result' => $pragPer,
                            'plagiarism_result_file' => $pragReference,
                            'submitted_date' => date('Y-m-d H:i:s', time()),
                            'evaluation_due_date' => $this->calculateEvaluationDueDate(
                                $studentAssignment->submission_last_date
                            ),
                            'submitted_file' => $fileS3Path,
                            'unicheck_details' => $unicheck_details,
                            'unicheck_file_details' => $unicheck_file_details,
                            'unicheck_check_details' => $unicheck_check_details,
                            'is_email_sent' => Result::EMAIL_NOT_SENT,
                            'latest' => Result::ACTIVE,
                            'evaluator_id' =>
                            $studentAssignment->enrollment->course['default_evaluator_id'], //02-04-2020
                            'bootcamp_id' =>
                            $studentAssignment->enrollment['bootcamp_id']
                        ];
                        if ($pragPer && $pragPer >= 40) {
                            $postArr1['status'] = Result::ACTIVE;

                            // UPDATE STUDENT ASSIGNMENT TABLE
                            $arrUpdateAssignment = [
                                'status' =>
                                StudentAssignment::STATUS_RESUBMITTED,
                                'submit_counter' =>
                                $studentAssignment->submit_counter - 1,
                                'updated_at' => date('Y-m-d H:i:s')
                            ];
                            $this->studentAssignmentRepo->update(
                                $studentAssignment->id,
                                $arrUpdateAssignment
                            );
                            
                        } elseif (!is_null($pragPer) && $pragPer < 40) {
                            $postArr1['status'] = Result::ACTIVE;

                            // UPDATE STUDENT ASSIGNMENT TABLE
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
                            if(!request()->has('adminId')){
                                $this->triggerStudentAssignmentSubmitEvent($studentAssignment->assignment, $studentAssignment->enrollment, 'Student.Assignment.Submit.AP');
                            }
                        } else {
                            $postArr1['status'] = Result::ACTIVE;
                        }

                        $result = $this->resultRepo->create($postArr1);

                        $res = [
                            'status' => 1,
                            'msg' => 'success',
                            'plag' => $uniCheckResult
                        ];
                    } elseif ($uniCheckResult['responseCode'] == 2) {
                        $msg = $uniCheckResult['msg'];
                        $stuMsg = $uniCheckResult['msg'];
                        $fileNamewthExtnsn = $uniCheckResult['fileName'];
                        // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                        $res = [
                            'status' => 2,
                            'msg' => $stuMsg
                        ];
                    } else {
                        $msg = $uniCheckResult['msg'];
                        $fileNamewthExtnsn = $uniCheckResult['fileName'];
                        // $senEmailToAdmin = $this->sendEmailtToAdminAboutUnicheck($msg, $enrollment_no, $assignment_code, $fileNamewthExtnsn);
                        $res = [
                            'status' => 2,
                            'msg' =>
                            'some technical issue occured. Please try after some time!'
                        ];
                    }
                } else {
                    Result::query()
                        ->where('student_id', auth()->user()->id)
                        ->where('assignment_id', $studentAssignment->id)
                        ->update(['latest' => Result::DEACTIVE, 'updated_at' => DB::raw('updated_at')]);
                    $postArr1 = [
                        'student_id' => auth()->user()->id,
                        'assignment_id' => $studentAssignment->id,
                        'submitted_date' => date('Y-m-d H:i:s', time()),
                        'evaluation_due_date' => $this->calculateEvaluationDueDate(
                            $studentAssignment->submission_last_date
                        ),
                        'submitted_file' => Storage::disk('s3')->url(
                            "uploads/assignments/submitted/{$fileName}"
                        ),
                        'is_email_sent' => Result::EMAIL_NOT_SENT,
                        'status' => Result::ACTIVE,
                        'latest' => Result::ACTIVE,
                        'evaluator_id' =>
                        $studentAssignment->enrollment->course['default_evaluator_id'], //02-04-2020
                        'bootcamp_id' =>
                        $studentAssignment->enrollment['bootcamp_id']
                    ];
                    $result = $this->resultRepo->create($postArr1);

                    // UPDATE STUDENT ASSIGNMENT TABLE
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
                    if(!request()->has('adminId')){
                        $this->triggerStudentAssignmentSubmitEvent($studentAssignment->assignment, $studentAssignment->enrollment, 'Student.Assignment.Submit.AP');
                    }
                    $res = [
                        'status' => 1,
                        'msg' => 'success'
                    ];
                }

                if (isset($result)) {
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
                                    $passign_criteria[0]->perSubMarks > 0
                                        ? $passign_criteria[0]->perSubMarks
                                        : 10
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
                                    $passign_criteria[0]->perWriMarkrs > 0
                                        ? $passign_criteria[0]->perWriMarkrs
                                        : 10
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
                            $this->resultExerciseRepo->create(
                                $resultScoreArray
                            );
                        }
                    }

                    // $arrUpdateAssignment = [
                    //     'status' => StudentAssignment::STATUS_SUBMITTED,
                    //     'submit_counter' =>
                    //         $studentAssignment->submit_counter - 1,
                    //     'updated_at' => date('Y-m-d H:i:s')
                    // ];
                    // $this->studentAssignmentRepo->update(
                    //     $studentAssignment->id,
                    //     $arrUpdateAssignment
                    // );
                }

                return $res;
            });
            if ($request->has('adminId')) {
                $id = $request->adminId;
                $user = User::where('id', $id)->select('full_name', 'email')->first();
                $this->triggerAdminAssignmentSubmitEvent($user,$studentAssignment, 'Admin.Assignment.Submit.AP');
                Activity::create([
                    'log_name' => 'Student Assignment Submission',
                    'description' => $user->full_name . ' has submitted student assignment successfully on behalf of student  for this enrollment with assignment id ' . $studentAssignment->id,
                    'subject_type' => Enrollment::class,
                    'event' =>  'Assignment Submitted',
                    'subject_id' => $studentAssignment->enrollment->id,
                    'causer_type' => User::class,
                    'causer_id' =>  $id,
                    'properties' => null,
                ]);
            }
            $response = $submit;
            if ($response['status'] == 1) {
                return [
                    'status' => 'success',
                    'message' => 'Attachment upload successful'
                ];
            }

            return [
                'status' => 1,
                'data' => [
                    'fileData' => $data,
                    'plag' => $response
                ],
                'error' => $response['msg']
            ];
        }
    }

    public function getResultPreview($assignment_id)
    {
        $data = StudentResultPreviewResource::make(
            $this->studentMyCoursesRepo->getResultPreview(
                auth()->user()->id,
                $assignment_id
            )
        );

        $res = [
            'status' => 1,
            'error' => null,
            'data' => [$data]
        ];

        return $res;
    }

    public function requestForCertificate()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['bootcampId'])) {
            $bootcampId = $input['bootcampId'];
        } else {
            $bootcampId = '';
        }

        $fetch = Enrollment::query()
            ->where('enrollment_code', $input['enrollment_code'])
            ->first();

        $update = Enrollment::find($fetch['id']);
        $update->request_for_certificate = Enrollment::ACTIVE;
        $update->save();

        $course = Course::find($fetch['course_id']);

        $batch = CourseBatch::find($fetch['batch_id']);
        if ($batch) {
            $batch_data = $batch->batch_date;
        } else {
            $batch_data = null;
        }

        $data = [
            'student_name' => auth()->user()->full_name,
            'course_name' => $course->course_name,
            'batch_name' => $batch_data,
            'enroll_code' => $input['enrollment_code']
        ];

        $adminEmail = 'admin@ipleaders.in';

        Mail::to($adminEmail)->queue(new CertificateRequestMail(data: $data));

        if ($update) {
            return [
                'status' => 1
            ];
        }
        return [
            'status' => 1,
            'error' => 'Some issue occurred'
        ];
    }

    /**
     * @param $submissionLastDate
     * @return string
     */
    private function calculateEvaluationDueDate($submissionLastDate): string
    {
        $submissionLastDate = Carbon::make($submissionLastDate);

        if ($submissionLastDate?->gt(today())) {
            return $submissionLastDate->addDays(7)->format('Y-m-d 23:59:59');
        }

        return today()
            ->addDays(7)
            ->format('Y-m-d 23:59:59');
    }

    public function getQuestionRelatedToEnrollment($enrollment_id)
    {
        $answer = [];
        $questions = [];
        $enrollment = Enrollment::where('id', $enrollment_id)->first(['course_id', 'student_id']);
        $questions = MockQuestion::where('course_id', $enrollment['course_id'])
            ->where('status', 1)->pluck('question');
        if (count($questions) > 0) {
            foreach ($questions as $question) {
                $answer[] = MockAnswer::where('question', $question)
                    ->where('student_id', $enrollment['student_id'])
                    ->pluck('id');
            }
            if (count($answer[0]) == 0) {
                $response = [
                    'data' => $questions,
                    'message' => 'success'
                ];

                return response()->json($response, 200);
            } else {
                return apiResponse(
                    [],
                    'Question already answered',
                );
            }
        } else {
            return apiResponse(
                [],
                'Question is not there for this course',
            );
        }
    }

    public function storeQuestionAnswer(Request $request)
    {
        // Validate the request data
        $validator = Validator::make($request->all(), [
            'question' => 'required|array',
            'question.*' => 'required|string',
            'answer' => 'required|array',
            'answer.*' => 'required|string',
            'enrollment_id' => 'required|integer|exists:enrollments,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 400);
        }

        // Retrieve the validated data
        $questions = $request->question;
        $answerText = $request->answer;
        $enrollment_id = $request->enrollment_id;
        $enrollmentExists = MockAnswer::where('enrollment_id', $enrollment_id)->first();
        if ($enrollmentExists) {
            return 'Question answer already submitted for this enrollment';
        } else {
            // Fetch the enrollment record once
            $enrollment = Enrollment::findOrFail($enrollment_id);

            // Prepare the data for bulk insert
            $data = [];
            foreach ($questions as $key => $question) {
                $data[] = [
                    'enrollment_id' => $enrollment_id,
                    'student_id' => $enrollment->student_id,
                    'question' => $question,
                    'answer' => $answerText[$key],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Perform the bulk insert
            MockAnswer::insert($data);
        }
        return apiResponse(
            [],
            'Answer saved successfully',
            statusCode: 200
        );
    }

    public function triggerAdminAssignmentSubmitEvent($user,$studentAssignment,$event)
    {
        $topicId = $studentAssignment->assignment->topic_id;
        $topicName = Topic::where('id', $topicId)->pluck('title')->implode(', ');
        
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'Assignment Submitted By Admin',
            'actionDescription' => '"' . $user->full_name . '" has submitted student assignment on behalf of student with assignment id "'.$studentAssignment->assignment->id.'" and Topic Name : "' . $topicName . '" for Course: "' . $studentAssignment->enrollment?->course->course_name . '" and Batch: "' . $studentAssignment->enrollment?->batch?->batch_date . '"',
            'student' => $studentAssignment->enrollment->student,
            'enrollmentId' => $studentAssignment->enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $studentAssignment->assignment->assignment_type,
                "exercise" => $studentAssignment->assignment->number_of_exercises
            ]
        ]));
    }

    public function triggerStudentAssignmentSubmitEvent($assignment,$enrollment,$event)
    {
        $topicId = $assignment->topic_id;
        $topicName = Topic::where('id', $topicId)->pluck('title')->implode(', ');
        
        event(new WebhookTriggered($event, [
            'type' => 'ap_assignment',
            'actionType' => 'Assignment Submitted By Student',
            'actionDescription' => 'Student has submitted assignment with assignment id "'.$assignment->id.'" and Topic Name : "'.$topicName. '" for Course: "' . $enrollment?->course?->course_name . '" and Batch: "' . $enrollment?->batch?->batch_date . '"',
            'student' => $enrollment->student,
            'enrollmentId' => $enrollment->id,
            'timestamp' => now(),
            'display_json' => [
                "topic_name" => $topicName,
                "type" => $assignment->assignment_type,
                'assignment_file' => $assignment->assignment_file
            ]
        ]));
    }
}
