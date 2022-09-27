<?php

namespace Modules\StudentFrontendEnrollment\Http\Traits;

use Arr;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Enrollment\Entities\Enrollment;
use Throwable;
use DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATFormReasonMaping;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Student\Entities\Student;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\StudentFrontendEnrollment\Http\Resources\CourseResource;
use Modules\StudentFrontendEnrollment\Http\Resources\GetCalendyResource;
use Modules\StudentFrontendEnrollment\Http\Resources\NewStudentResultResource;
use Modules\StudentFrontendEnrollment\Http\Resources\ProjectEnrolmentResource;
use Modules\StudentFrontendEnrollment\Http\Resources\ResultResource;
use Modules\StudentFrontendEnrollment\Http\Resources\StudentResultResource;
use Modules\StudentFrontendEnrollment\Repositories\Interfaces\StudentFrontendEnrollmentRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;

trait CourseAssignmentTrait
{
    private StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo;
    private CourseRepositoryInterface $courseRepo;
    private UserRepositoryInterface $userRepo;
    private StudentDashboardRepositoryInterface $studentDashboardRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;

    public function __construct(
        StudentFrontendEnrollmentRepositoryInterface $stdFrnEnrRepo,
        CourseRepositoryInterface $courseRepo,
        UserRepositoryInterface $userRepo,
        StudentDashboardRepositoryInterface $studentDashboardRepo,
        EnrollmentRepositoryInterface $enrollmentRepo
    ) {
        $this->stdFrnEnrRepo = $stdFrnEnrRepo;
        $this->courseRepo = $courseRepo;
        $this->userRepo = $userRepo;
        $this->studentDashboardRepo = $studentDashboardRepo;
        $this->enrollmentRepo = $enrollmentRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function course_faqs($course_id): mixed
    {
        $data = CourseResource::collection(
            $this->stdFrnEnrRepo->getAllFaqs($course_id)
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
                'error' => 'Data not available'
            ];
        }
        return $res;
    }

    /**
     * @param Enrollment $enrollment
     * @return array|JsonResponse
     */
    public function enrollment_faqs(Enrollment $enrollment): JsonResponse|array
    {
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

        $total_result_per_page = 20;
        if (!is_null(request('page'))) {
            $count =
                request('page') * $total_result_per_page -
                $total_result_per_page;
            $offset = $count;
        } else {
            $offset = 0;
        }

        if (
            !is_null($enrollment->package_id) &&
            is_null($enrollment->batch_id)
        ) {
            return response()->json([
                'status' => 'success',
                'data' => [],
                'meta' => [
                    'total' => 0,
                    'current' => 1,
                    'perPage' => $total_result_per_page,
                    'course' => null,
                    'batch' => null,
                    'package' => null,
                    'bootcamp' => null
                ]
            ]);
        }

        $data = CourseResource::collection(
            $this->stdFrnEnrRepo->getFaqs(
                $enrollment->course_id,
                $total_result_per_page,
                $offset
            )
        );
        if (count($data) > 0) {
            return [
                'status' => 'success',
                'data' => $data,
                'meta' => [
                    'total' => $this->stdFrnEnrRepo->getFaqsCount(
                        $enrollment->course_id
                    ),
                    'current' => (int) (request('page') ?? 1),
                    'perPage' => $total_result_per_page,
                    'course' => $this->stdFrnEnrRepo->getCourse($enrollment->id)
                        ?->course_name,
                    'batch' => $this->stdFrnEnrRepo->getBatch($enrollment->id)
                        ?->batch_date,
                    'package' => null,
                    'bootcamp' => null
                ]
            ];
        }

        return [
            'status' => 'success',
            'data' => [],
            'meta' => [
                'total' => $this->stdFrnEnrRepo->getFaqsCount(
                    $enrollment->course_id
                ),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $total_result_per_page,
                'course' => $this->stdFrnEnrRepo->getCourse($enrollment->id)
                    ?->course_name,
                'batch' => $this->stdFrnEnrRepo->getBatch($enrollment->id)
                    ?->batch_date,
                'package' => null,
                'bootcamp' => null
            ]
        ];
    }

    /**
     * @return mixed
     */
    public function getcalendy(Course $course): mixed
    {
        $data = [];
        if ($course->student_coach_id) {
            $student_coach_id = $this->userRepo
                ->findById($course->student_coach_id)
                ->only(['full_name', 'calendly_link']);

            $student_coach_id['name'] = $student_coach_id['full_name'];
            $student_coach_id['calendlyLink'] =
                $student_coach_id['calendly_link'];
            unset($student_coach_id['full_name']);
            unset($student_coach_id['calendly_link']);
        }
        $student_coach_id['type'] = 'Coach';
        array_push($data, $student_coach_id);

        if ($course->default_evaluator_id) {
            $default_evaluator_id = $this->userRepo
                ->findById($course->default_evaluator_id)
                ->only(['full_name', 'calendly_link']);

            $default_evaluator_id['name'] = $default_evaluator_id['full_name'];
            $default_evaluator_id['calendlyLink'] =
                $default_evaluator_id['calendly_link'];
            unset($default_evaluator_id['full_name']);
            unset($default_evaluator_id['calendly_link']);
        }

        $default_evaluator_id['type'] = 'Subjective Evaluator';
        array_push($data, $default_evaluator_id);

        if ($course->default_written_evaluator_id) {
            $default_written_evaluator_id = $this->userRepo
                ->findById($course->default_written_evaluator_id)
                ->only(['full_name', 'calendly_link']);

            $default_written_evaluator_id['name'] =
                $default_written_evaluator_id['full_name'];
            $default_written_evaluator_id['calendlyLink'] =
                $default_written_evaluator_id['calendly_link'];
            unset($default_written_evaluator_id['full_name']);
            unset($default_written_evaluator_id['calendly_link']);
        }

        $default_written_evaluator_id['type'] = 'Writing Evaluator';
        array_push($data, $default_written_evaluator_id);

        if ($course->placement_id) {
            $placement_id = $this->userRepo
                ->findById($course->placement_id)
                ->only(['full_name', 'calendly_link']);

            $placement_id['name'] = $placement_id['full_name'];
            $placement_id['calendlyLink'] = $placement_id['calendly_link'];
            unset($placement_id['full_name']);
            unset($placement_id['calendly_link']);
        }

        $placement_id['type'] = 'Placements Team';
        array_push($data, $placement_id);

        if ($course->student_writing_coach_id) {
            $student_writing_coach_id = $this->userRepo
                ->findById($course->student_writing_coach_id)
                ->only(['full_name', 'calendly_link']);

            $student_writing_coach_id['name'] =
                $student_writing_coach_id['full_name'];
            $student_writing_coach_id['calendlyLink'] =
                $student_writing_coach_id['calendly_link'];
            unset($student_writing_coach_id['full_name']);
            unset($student_writing_coach_id['calendly_link']);
        }

        $student_writing_coach_id['type'] = 'Writing Coach';
        array_push($data, $student_writing_coach_id);

        if ($course->freelance_id) {
            $freelance_id = $this->userRepo
                ->findById($course->freelance_id)
                ->only(['full_name', 'calendly_link']);

            $freelance_id['name'] = $freelance_id['full_name'];
            $freelance_id['calendlyLink'] = $freelance_id['calendly_link'];
            unset($freelance_id['full_name']);
            unset($freelance_id['calendly_link']);
        }
        $freelance_id['type'] = 'Freelancing Team';
        array_push($data, $freelance_id);

        return [
            'status' => 1,
            'data' => $data,
            'error' => null
        ];
    }

    /**
     * @return mixed
     */
    public function getcalendyData(Enrollment $enrollment): mixed
    {
        $course = Course::where('id', $enrollment->course_id)->first();
        $data = [];
        if (
            $course->student_coach_id &&
            $course->studentCoach->calendly_link != null
        ) {
            $student_coach_id = $this->userRepo
                ->findById($course->student_coach_id)
                ->only(['full_name', 'calendly_link', 'id', 'email', 'phone']);

            $student_coach_id['id'] = $student_coach_id['id'];
            $student_coach_id['name'] = $student_coach_id['full_name'];
            $student_coach_id['email'] = $student_coach_id['email'];
            $student_coach_id['phone'] = $student_coach_id['phone'];
            $student_coach_id['calendyLink'] =
                $student_coach_id['calendly_link'];
            unset($student_coach_id['full_name']);
            unset($student_coach_id['calendly_link']);
            $student_coach_id['role'] = 'Coach';
            array_push($data, $student_coach_id);
        }

        if (
            $course->default_evaluator_id &&
            $course->defaultEvaluator->calendly_link != null
        ) {
            $default_evaluator_id = $this->userRepo
                ->findById($course->default_evaluator_id)
                ->only(['full_name', 'calendly_link', 'id', 'email', 'phone']);

            $default_evaluator_id['id'] = $default_evaluator_id['id'];
            $default_evaluator_id['name'] = $default_evaluator_id['full_name'];
            $default_evaluator_id['email'] = $default_evaluator_id['email'];
            $default_evaluator_id['phone'] = $default_evaluator_id['phone'];
            $default_evaluator_id['calendyLink'] =
                $default_evaluator_id['calendly_link'];
            unset($default_evaluator_id['full_name']);
            unset($default_evaluator_id['calendly_link']);
            $default_evaluator_id['role'] = 'Subjective Evaluator';
            array_push($data, $default_evaluator_id);
        }

        if (
            $course->default_written_evaluator_id &&
            $course->defaultWritingEvaluator->calendly_link != null
        ) {
            $default_written_evaluator_id = $this->userRepo
                ->findById($course->default_written_evaluator_id)
                ->only(['full_name', 'calendly_link', 'id', 'email', 'phone']);

            $default_written_evaluator_id['id'] =
                $default_written_evaluator_id['id'];
            $default_written_evaluator_id['name'] =
                $default_written_evaluator_id['full_name'];
            $default_written_evaluator_id['name'] =
                $default_written_evaluator_id['email'];
            $default_written_evaluator_id['phone'] =
                $default_written_evaluator_id['phone'];
            $default_written_evaluator_id['calendyLink'] =
                $default_written_evaluator_id['calendly_link'];
            unset($default_written_evaluator_id['full_name']);
            unset($default_written_evaluator_id['calendly_link']);
            $default_written_evaluator_id['role'] = 'Writing Evaluator';
            array_push($data, $default_written_evaluator_id);
        }

        if (
            $course->placement_id &&
            $course->placement->calendly_link != null
        ) {
            $placement_id = $this->userRepo
                ->findById($course->placement_id)
                ->only(['full_name', 'calendly_link', 'id', 'email', 'phone']);

            $placement_id['id'] = $placement_id['id'];
            $placement_id['name'] = $placement_id['full_name'];
            $placement_id['email'] = $placement_id['email'];
            $placement_id['phone'] = $placement_id['phone'];
            $placement_id['calendyLink'] = $placement_id['calendly_link'];
            unset($placement_id['full_name']);
            unset($placement_id['calendly_link']);
            $placement_id['role'] = 'Placements Team';
            array_push($data, $placement_id);
        }

        if (
            $course->student_writing_coach_id &&
            $course->studentWritingCoach->calendly_link != null
        ) {
            $student_writing_coach_id = $this->userRepo
                ->findById($course->student_writing_coach_id)
                ->only(['full_name', 'calendly_link', 'id', 'email', 'phone']);

            $student_writing_coach_id['id'] = $student_writing_coach_id['id'];
            $student_writing_coach_id['name'] =
                $student_writing_coach_id['full_name'];
            $student_writing_coach_id['email'] =
                $student_writing_coach_id['email'];
            $student_writing_coach_id['phone'] =
                $student_writing_coach_id['phone'];
            $student_writing_coach_id['calendyLink'] =
                $student_writing_coach_id['calendly_link'];
            unset($student_writing_coach_id['full_name']);
            unset($student_writing_coach_id['calendly_link']);
            $student_writing_coach_id['role'] = 'Writing Coach';
            array_push($data, $student_writing_coach_id);
        }

        if (
            $course->freelance_id &&
            $course->freelancer->calendly_link != null
        ) {
            $freelance_id = $this->userRepo
                ->findById($course->freelance_id)
                ->only(['full_name', 'calendly_link', 'id', 'email', 'phone']);

            $freelance_id['id'] = $freelance_id['id'];
            $freelance_id['name'] = $freelance_id['full_name'];
            $freelance_id['email'] = $freelance_id['email'];
            $freelance_id['phone'] = $freelance_id['phone'];
            $freelance_id['calendyLink'] = $freelance_id['calendly_link'];
            unset($freelance_id['full_name']);
            unset($freelance_id['calendly_link']);
            $freelance_id['role'] = 'Freelancing Team';
            array_push($data, $freelance_id);
        }

        return [
            'status' => 'success',
            'data' => $data
        ];
    }

    public function toppers_list(Enrollment $enrollment)
    {
        $results = $this->studentDashboardRepo->getTopperListData(
            $enrollment->id,
            $enrollment->course_id,
            $enrollment->batch_id
        );
        // $r = [];
        // foreach($results as $val){
        //     array_push($r, $val->student_id);
        // }
        // return $r;
        if (count($results) > 0) {
            $list = [];
            $completed_list = [];
            $pos = 1;
            $count = [];
            $list_data = [];

            for ($i = 0; $i < count($results); $i++) {
                $result = ResultExerciseScore::where(
                    'result_id',
                    $results[$i]->id
                )->count();
                if ($result != 0) {
                    array_push($count, $result);
                    // $sum = ResultExerciseScore::where('result_id', $results[$i]->id)->sum('obtain_marks');
                    // $course = Course::query()
                    //         ->whereRelation(
                    //             'enrollments',
                    //             fn(Builder $builder) => $builder->whereRelation(
                    //                 'studentAssignments',
                    //                 fn(Builder $builder) => $builder->whereRelation(
                    //                     'results',
                    //                     fn(Builder $builder) => $builder->where(
                    //                         'assignment_id',
                    //                         $results[$i]->assignment_id
                    //                     )
                    //                 )
                    //             )
                    //         )
                    //         ->first();
                    // $batch = CourseBatch::query()
                    //     ->whereRelation(
                    //         'enrollments',
                    //         fn(Builder $builder) => $builder->whereRelation(
                    //             'studentAssignments',
                    //             fn(Builder $builder) => $builder->whereRelation(
                    //                 'results',
                    //                 fn(Builder $builder) => $builder->where(
                    //                     'assignment_id',
                    //                     $results[$i]->assignment_id
                    //                 )
                    //             )
                    //         )
                    //     )
                    //     ->first();
                    // $student = Student::query()
                    //     ->whereRelation(
                    //         'enrollments',
                    //         fn(Builder $builder) => $builder->whereRelation(
                    //             'studentAssignments',
                    //             fn(Builder $builder) => $builder->whereRelation(
                    //                 'results',
                    //                 fn(Builder $builder) => $builder->where(
                    //                     'assignment_id',
                    //                     $results[$i]->assignment_id
                    //                 )
                    //             )
                    //         )
                    //     )
                    //     ->first();

                    // $details = [
                    //     'cnt' => $result,
                    //     'sum' => $sum,
                    //     // 'course_name' => $course->course_name,
                    //     // 'batch_name' => $batch->batch_date,
                    //     'fullname' => $student->full_name,
                    //     'status' => 'A' // static, have to change after discussion
                    // ];

                    // $list_data = [
                    //     'cnt' => $result,
                    //     'details' => [$details]
                    // ];

                    // if(count($list)>0){
                    //     foreach($list as $index => $data){
                    //         if(array_key_exists('cnt', $data) && $data['cnt'] === $list_data['cnt']){
                    //             $list[$index] = [
                    //                 'cnt'  => $data['cnt'],
                    //                 'details' => [
                    //                     $data['details'][0],
                    //                     $list_data['details'][0]
                    //                 ]
                    //             ];
                    //             // dump('Found');
                    //             break;
                    //         } else{
                    //             array_push($list, $list_data);
                    //         }
                    //     }
                    // } else{
                    //     array_push($list, $list_data);
                    // }
                }
            }
            $unique = array_unique($count);
            rsort($unique);
            $sorted_result = [];
            $c = 0;
            for ($x = 0; $x < count($unique); $x++) {
                $student_list = [];
                for ($i = 0; $i < count($results); $i++) {
                    $result = ResultExerciseScore::where(
                        'result_id',
                        $results[$i]->id
                    )->count();
                    if ($result != 0) {
                        if ($result == $unique[$x]) {
                            $student = Student::query()
                                ->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'id',
                                        $results[$i]->id
                                    )
                                )
                                ->get();
                            foreach ($student as $value) {
                                array_push($student_list, $value->id);
                            }
                        }
                    }
                }
                $stud = $student_list;
                $final_stud = [];
                for ($s = 0; $s < count($stud); $s++) {
                    $student = Student::where('id', $stud[$s])->first();
                    array_push($final_stud, [
                        'name' => $student->full_name
                    ]);
                }
                $final_student_list = collect($final_stud)
                    ->unique('name')
                    ->values()
                    ->all();
                array_push($sorted_result, [
                    'rank' => ++$c,
                    'submission' => $unique[$x],
                    'students' => $final_student_list
                    // "students" => [
                    //     [
                    //         "name" => "sn das"
                    //     ],
                    //     [
                    //         "name" => "test user"
                    //     ]
                    // ]
                ]);
            }
            return [
                'status' => 'success',
                'data' => $sorted_result,
                'meta' => [
                    'course' => $enrollment->course?->course_name,
                    'batch' => $enrollment->batch?->batch_date,
                    'package' => $enrollment->package?->name,
                    'bootcamp' => $enrollment->bootcamp_name
                ]
            ];

            $data = collect($list)
                ->sortByDesc('details.sum')
                ->unique('cnt')
                ->values()
                ->all();
            // return $data;
            // $data = Arr::only($data, [
            //     'sum',
            //     'cnt'
            // ]);

            // $res = [
            //     'status' => 'success',
            //     'data' => $data,
            //     'error' => null
            // ];
            $res = [
                'status' => 'success',
                'data' => [
                    [
                        'rank' => 1,
                        'submission' => 11,
                        'students' => [
                            [
                                'name' => 'sn das'
                            ]
                        ]
                    ]
                ],
                'meta' => [
                    'course' => 'M&A Course',
                    'batch' => 'DEC-01-2022'
                ]
            ];
        }

        if (count($results) <= 0) {
            $res = [
                'status' => 'error',
                'data' => 'Toppers Not Available',
                'meta' => [
                    'course' => $enrollment->course?->course_name,
                    'batch' => $enrollment->batch?->batch_date,
                    'package' => $enrollment->package?->name,
                    'bootcamp' => $enrollment->bootcamp_name
                ]
            ];
        }
        return $res;
    }

    public function topper_list(Course $course, CourseBatch $batch)
    {
        $results = $this->studentDashboardRepo->getTopperData(
            1,
            $course->id,
            $batch->id
        );

        if (count($results) > 0) {
            $list = [];
            $completed_list = [];
            $pos = 1;
            $count = [];

            for ($i = 0; $i < count($results); $i++) {
                $result = ResultExerciseScore::where(
                    'result_id',
                    $results[$i]->id
                )->count();
                if ($result != 0) {
                    array_push($count, $result);
                    $sum = ResultExerciseScore::where(
                        'result_id',
                        $results[$i]->id
                    )->sum('obtain_marks');
                    $course = Course::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();
                    $batch = CourseBatch::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();
                    $student = Student::query()
                        ->whereRelation(
                            'enrollments',
                            fn(Builder $builder) => $builder->whereRelation(
                                'studentAssignments',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'results',
                                    fn(Builder $builder) => $builder->where(
                                        'assignment_id',
                                        $results[$i]->assignment_id
                                    )
                                )
                            )
                        )
                        ->first();

                    $details = [
                        'cnt' => $result,
                        'sum' => $sum,
                        'course_name' => $course->course_name,
                        'batch_name' => $batch->batch_date,
                        'fullname' => $student->full_name,
                        'status' => 'A' // static, have to change after discussion
                    ];

                    $list_data = [
                        'cnt' => $result,
                        'details' => [$details]
                    ];

                    if (count($list) > 0) {
                        foreach ($list as $index => $data) {
                            if (
                                array_key_exists('cnt', $data) &&
                                $data['cnt'] === $list_data['cnt']
                            ) {
                                $list[$index] = [
                                    'cnt' => $data['cnt'],
                                    'details' => [
                                        $data['details'][0],
                                        $list_data['details'][0]
                                    ]
                                ];
                                // dump('Found');
                                break;
                            } else {
                                array_push($list, $list_data);
                            }
                        }
                    } else {
                        array_push($list, $list_data);
                    }

                    // calculation of position
                    // $my_result = $this->studentDashboardRepo->getCurrentStudentData($enrollment->id);
                    // if(!($my_result)){
                    //     $my_result = 0;
                    //     $pos = null;
                    // } else{
                    //     $my_result = (int)$my_result->sum;
                    //     $sum = (int)$sum;
                    //     if($sum > $my_result){
                    //         $pos = $pos + 1;
                    //     }
                    // }
                }
            }
            // $course_batch = [
            //     'course_name_id' => $enrollment->course_id,
            //     'batch_name_id' => $enrollment->batch_id
            // ];

            // dump($details['sum']);

            // $final_array = [
            //     // $course_batch,
            //     'list' => collect($list)->sortByDesc('details.sum')->unique('cnt')->values()->all(),
            //     'studentPositions' => $pos
            // ];

            $res = [
                'status' => 1,
                'data' => collect($list)
                    ->sortByDesc('details.sum')
                    ->unique('cnt')
                    ->values()
                    ->all(),
                'error' => null
            ];
        }

        if (count($results) <= 0) {
            $res = [
                'status' => 1,
                'data' => [],
                'error' => 'Toppers Not Available'
            ];
        }
        return $res;
    }

    public function getStudentCourseBatch()
    {
        $batch = null;
        $metadata = Enrollment::query()
            ->where('enrollments.status', Enrollment::ACTIVE)
            ->where('enrollments.student_id', auth()->user()->id)
            ->where('enrollments.course_activated', Enrollment::ACTIVE)
            ->whereNotNull('p1.kan_project_id')
            ->whereNotNull('p2.kan_project_id')
            ->leftJoin('courses as c', 'c.id', '=', 'enrollments.course_id')
            ->leftJoin(
                'projects as p1',
                'p1.course_id',
                '=',
                'enrollments.course_id'
            )
            ->leftJoin(
                'projects as p2',
                'p2.batch_id',
                '=',
                'enrollments.batch_id'
            )
            ->get();
        $data = ProjectEnrolmentResource::collection($metadata);

        foreach ($data as $key => $val) {
            $data2[$key] = $val['batch_id'];

            $batch = CourseBatch::query()
                ->where('id', $val['batch_id'])
                ->first('batch_date');

            $data[$key]['course_batch_name'] =
                $val['course_name'] . '(' . $batch['batch_date'] . ')';
            $data[$key]['courseId'] = $val['course_id'];
            $data[$key]['batchId'] = $val['batch_id'];
        }

        $res = [
            'status' => 1,
            'error' => null,
            'data' => $data
        ];

        // if(count($data)<=0){
        //     $res = [
        //         'status' => 1,
        //         'data' => [],
        //         'error'=> "result not found" ,
        //     ];
        // }
        return $res;
    }

    public function result_listing(Enrollment $enrollment)
    {
        $data = StudentResultResource::collection(
            $this->stdFrnEnrRepo->getResult($enrollment->id)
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
                'error' => 'result not found'
            ];
        }
        return $res;
    }

    public function enrollment_result(Enrollment $enrollment)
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

        $data = NewStudentResultResource::collection(
            $this->stdFrnEnrRepo->getEnrollmentResult(
                $enrollment->id,
                $total_result_per_page,
                $offset
            )
        );

        return [
            'status' => 'success',
            'data' => $data,
            'meta' => [
                'total' => $this->stdFrnEnrRepo->getResultCount(
                    $enrollment->id
                ),
                'current' => (int) (request('page') ?? 1),
                'perPage' => $total_result_per_page,
                'course' => $this->stdFrnEnrRepo->get_course_related_to_enrollment(
                    $enrollment->id
                )?->course_name,
                'batch' => $this->stdFrnEnrRepo->get_batch_related_to_enrollment(
                    $enrollment->id
                )?->batch_date
            ]
        ];
    }

    public function submit_evaluation(Request $request)
    {
        $data = DB::transaction(function () use ($request) {
            // table => 'evaluator_csat_form'
            $evaluatorcsatform = new EvaluatorCSATForm();
            $evaluatorcsatform->student_id = auth()->user()->id;
            $evaluatorcsatform->result_id = $request->resultId;
            $evaluatorcsatform->evaluator_id = $request->evaluatorId;
            $evaluatorcsatform->rating = $request->rating;
            $evaluatorcsatform->comment = $request->details;
            $evaluatorcsatform->status = EvaluatorCSATForm::STATUS_TYPE_1;
            $evaluatorcsatform->other_option = $request->otherComment
                ? $request->otherComment
                : null;
            $evaluatorcsatform->save();

            $csat_id = $evaluatorcsatform->id;

            for ($i = 0; $i < count($request->reason); $i++) {
                // table => 'evaluator_csat_form_reason_maping'
                $evaluatorcsatformreasonmapping = new EvaluatorCSATFormReasonMaping();
                $evaluatorcsatformreasonmapping->csat_id = $csat_id;
                $evaluatorcsatformreasonmapping->reason_id =
                    $request->reason[$i];
                $evaluatorcsatformreasonmapping->save();
            }
            return $evaluatorcsatform;
        });

        $res = [
            'status' => 1,
            'data' => 'successful',
            'error' => null
        ];

        if (!isset($data->id)) {
            $res = [
                'status' => 1,
                'data' => 'Unsuccessful',
                'error' => null
            ];
        }
        return $res;
    }
}
