<?php

namespace Modules\Student\Http\Traits;

use App\Traits\ActivationAndDeactivationProcess;
use Exception;
use Firebase\JWT\JWT;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Package\Entities\Package;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;
use Modules\Result\Entities\Result;
use Modules\Student\Emails\StudentPasswordGeneration;
use Modules\Student\Emails\StatusActivated;
use Modules\Student\Emails\StatusDeactivated;
use Modules\Student\Entities\Student;
use Modules\Student\Exports\StudentExportWithEnrollmentForm;
use Modules\Student\Http\Resources\SearchStudentResource;
use Modules\Student\Http\Resources\StudentCustomSearchResource;
use Modules\Student\Http\Resources\StudentEnrollmentShowResource;
use Modules\Student\Http\Resources\StudentResource;
use Modules\Student\Jobs\EnrollmentFormCSVDownload;
use Modules\Student\Jobs\InternationalStudentsBookCsvJob;
use Modules\Student\Jobs\StudentCSVDownloadStart;
use Modules\Student\Jobs\DeactivateStudentEdmingleBatches;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Resources\StudentEnrollmentAssignmentResource;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use GuzzleHttp\Client;
use Modules\Country\Entities\Country;
use App\Models\EdmingleCountry;
use Carbon\Carbon;
use Modules\Student\Http\Resources\ActiveStudentResourse;
use Illuminate\Database\QueryException;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\MockAnswer;
use Modules\Course\Entities\MockQuestion;
use Modules\Student\Emails\UpdateRevenueError;
use Modules\Student\Http\Resources\SearchCityResource;
use Modules\Student\Jobs\SendStudentSubscriberTokenToFCM;
use Modules\Student\Jobs\SendStudentSubscriberTokenToScheduleApp;
use Modules\Webhook\Events\WebhookTriggered;
use PhpOffice\PhpSpreadsheet\Calculation\Web;

trait StudentTrait
{
    use ActivationAndDeactivationProcess;
    use kanboardTrait;

    /**
     * @param $data
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($data, $rows): array
    {
        $totalRecordsCount = $this->studentRepo->allWithSearchWithOutPaginationCount(
            $data
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->studentRepo->allWithSearchCountWithNextPageCursor(
                    $data,
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->studentRepo->allWithSearchCountWithPreviousPageCursor(
                $data,
                $cursor->id,
                ['*']
            );
            return [
                'from' =>
                $totalRecordsCount - ($rows + $totalAfterCursor - 1) > 0
                    ? $totalRecordsCount - ($rows + $totalAfterCursor - 1)
                    : 1,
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
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        return SearchStudentResource::collection(
            $this->studentRepo->searchStudents()
        )->additional([
            'meta' => ['total' => $this->studentRepo->searchStudentsCount()]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function searchStudentsWithArray(): JsonResponse
    {
        return apiResponse($this->studentRepo->searchStudentsWithArray());
    }

    /**
     * @return string
     */
    public function generateRegistrationCode($student_id): string
    {
        return 'STU' . now()->format('Ymd') . '/' . $student_id;
    }

    /**
     * @param array $request
     * @return string
     */
    public function generatePassword(array $request): string
    {
        $password = Str::random(8);
        Mail::to($request['email'])->queue(
            new StudentPasswordGeneration([
                'full_name' => $request['full_name'],
                'password' => $password,
                'email' => $request['email']
            ])
        );
        return Hash::make($password);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function searchCustom(): AnonymousResourceCollection
    {
        return StudentCustomSearchResource::collection(
            $this->studentRepo->searchStudentsWithCustomResponse()
        );
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show_profile(Student $student): JsonResponse
    {
        return apiResponse(['profile' => StudentResource::make($student)]);
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show_enrollment_form_data(Student $student): JsonResponse
    {
        $data = EnrollmentQuestionAnswer::where(
            'student_id',
            $student->id
        )->get();

        $question_answer = [];

        /********************************************************************** */
        /**********************   Get and Set Know About Lawsikho  **************/
        $kno_abt_ls = KnowAboutLawsikhoStudentAnswer::where(
            'student_id',
            $student->id
        )->get();
        $know_about_lawsikho = [];

        foreach ($kno_abt_ls as $kal) {
            $question = KnowAboutLawsikhoQuestion::where(
                'id',
                $kal->answer_id
            )->first();
            if ($question->question == 'Other') {
                array_push($know_about_lawsikho, $kal->is_other);
            } else {
                array_push($know_about_lawsikho, $question->question);
            }
        }
        $qstn = [
            'question' => 'How did you come to know about Lawsikho?',
            'answer' => [
                ['answer' => $know_about_lawsikho]
            ]
        ];
        array_push($question_answer, $qstn);
        /************************************************************************ */


        // check if logged in user has data
        if (count($data) > 0) {
            foreach ($data as $value) {
                $question = EnrollmentQuestion::where(
                    'id',
                    $value->question_id
                )->first();

                $qstn = [
                    'question' => $question->question,
                    'answer' => $this->enrollmentQuestionAnswerRepo->specificStudentWithSpecificQuestion(
                        $student->id,
                        $question->id,
                        ['is_other', 'answer']
                    )
                ];

                array_push($question_answer, $qstn);
            }
        }
        return apiResponse(['enrollment_form_data' => $question_answer]);
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function show_enrollments(Student $student): JsonResponse
    {
        return apiResponse([
            'enrollments' => StudentEnrollmentShowResource::collection(
                $this->studentSimpleEnrollment($student)
            ),
            'packages' => $this->studentPackageEnrollmentPackageNames($student),
            'bootcamps' => $this->studentBootcampsEnrollmentBootcampNames(
                $student
            ),
            'student' => [
                'id' => $student->id,
                'name' => $student->full_name,
                'email' => $student->email
            ]
        ]);
    }

    /**
     * @param Student $student
     * @return Collection
     */
    protected function studentSimpleEnrollment(Student $student): Collection
    {
        return $student
            ->enrollments()
            ->whereNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->with([
                'course',
                'batch',
                'student',
                'package',
                'referencePackage',
                'creator',
                'updater',
                'studentAssignments' => function ($query) {
                    $query->selectRaw('enrollment_id, sum(number_of_exercises) as total_exercises')
                        ->groupBy('enrollment_id');
                }
            ])
            ->get();
    }

    /**
     * @param Student $student
     * @return mixed
     */
    protected function studentPackageEnrollmentPackageNames(Student $student): mixed
    {
        return $student
            ->enrollments // Accessing the enrollments relationship directly
            ->whereNotNull('package_id')
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->whereNull('batch_id')
            ->load('package:id,name,image_path') // Using load() to eager load package relationship
            ->unique('package_id')
            ->map(function ($enrollment) {
                return [
                    'package_name' => $enrollment->package->name,
                    'package_id' => $enrollment->package_id,
                    'package_img' => $enrollment->package->image_path ? $enrollment->package->image_path : 'https://images.unsplash.com/photo-1452421822248-d4c2b47f0c81?crop=entropy&cs=tinysrgb&fm=jpg&ixlib=rb-1.2.1&q=80&raw_url=true&ixid=MnwxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8&auto=format&fit=crop&w=1374',
                    'package_assign_date' => $enrollment->created_at
                ];
            })
            ->values()
            ->all();
    }



    /**
     * @param Student $student
     * @return mixed
     */
    protected function studentBootcampsEnrollmentBootcampNames(Student $student): mixed
    {
        return $student
            ->enrollments
            ->whereNotNull('bootcamp_id')
            ->whereNull('package_id')
            ->unique('bootcamp_id')
            ->map(function ($enrollment) {
                return [
                    'bootcamp_id' => $enrollment->bootcamp_id,
                    'bootcamp_name' => $enrollment->bootcamp_name,
                    'bootcamp_assign_date' => $enrollment->created_at
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param Package $package
     * @param Student $student
     * @return AnonymousResourceCollection
     */
    public function show_package_enrollments(
        Package $package,
        Student $student
    ): AnonymousResourceCollection {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return StudentEnrollmentShowResource::collection(
            $this->show_package_enrollments_query($student, $package, $rows)
        )->additional([
            'meta' => [
                'package' => [
                    'id' => $package->id ?? null,
                    'name' => $package->name ?? null
                ],
                'student' => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'email' => $student->email
                ],
                'with_batch' => $this->enrollmentRepo->withBatchPackageCount(
                    $package->id,
                    $student->id
                ),
                'without_batch' => $this->enrollmentRepo->withOutBatchPackageCount(
                    $package->id,
                    $student->id
                ),
                'total' =>
                $this->enrollmentRepo->withBatchPackageCount(
                    $package->id,
                    $student->id
                ) +
                    $this->enrollmentRepo->withOutBatchPackageCount(
                        $package->id,
                        $student->id
                    ),
                'range' => $this->calculateRangeForCursorForPackageEnrollments(
                    $rows,
                    $student,
                    $package
                )
            ]
        ]);
    }

    /**
     * @param Student $student
     * @param Package $package
     * @param $count
     * @return CursorPaginator
     */
    private function show_package_enrollments_query(
        Student $student,
        Package $package,
        $count
    ): CursorPaginator {
        return $this->show_package_enrollments_general_query(
            $student,
            $package
        )->cursorPaginate($count);
    }

    private function show_package_enrollments_general_query(
        Student $student,
        Package $package
    ) {
        return $student
            ->enrollments()
            ->where('package_id', $package->id)
            ->whereNull('bootcamp_id')
            ->whereNull('bootcamp_name')
            ->when(
                !is_null(request('with_batch')) && request('with_batch') == 1,
                fn (Builder $builder) => $builder->whereNotNull('batch_id')
            )
            ->when(
                is_null(request('with_batch')) || request('with_batch') == 0,
                fn (Builder $builder) => $builder->whereNull('batch_id')
            )
            // ->whereNull('batch_id')
            ->latest('id');
    }

    /**
     * @param $rows
     * @param Student $student
     * @param Package $package
     * @return array
     */
    private function calculateRangeForCursorForPackageEnrollments(
        $rows,
        Student $student,
        Package $package
    ): array {
        $totalRecordsCount = $this->allWithSearchWithOutPaginationCountPackageEnrollments(
            $student,
            $package
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->allWithSearchCountWithNextPageCursorPackageEnrollments(
                    $cursor->id,
                    $student,
                    $package,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->allWithSearchCountWithPreviousPageCursorPackageEnrollments(
                $cursor->id,
                $student,
                $package,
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
     * @param Student $student
     * @param Package $package
     * @return int
     */
    private function allWithSearchWithOutPaginationCountPackageEnrollments(
        Student $student,
        Package $package
    ): int {
        return $this->show_package_enrollments_general_query(
            $student,
            $package
        )->count();
    }

    /**
     * @param int $id
     * @param Student $student
     * @param Package $package
     * @return int
     */
    private function allWithSearchCountWithNextPageCursorPackageEnrollments(
        int $id,
        Student $student,
        Package $package
    ): int {
        return $this->show_package_enrollments_general_query($student, $package)
            ->where('id', '>=', $id)
            ->count();
    }

    /**
     * @param $id
     * @param $student
     * @param $package
     * @return int
     */
    private function allWithSearchCountWithPreviousPageCursorPackageEnrollments(
        $id,
        $student,
        $package
    ): int {
        return $this->show_package_enrollments_general_query($student, $package)
            ->where('id', '<=', $id)
            ->count();
    }

    /**
     * @param int $bootcamp
     * @param Student $student
     * @return AnonymousResourceCollection
     */
    public function show_bootcamp_enrollments(
        int $bootcamp,
        Student $student
    ): AnonymousResourceCollection {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return StudentEnrollmentShowResource::collection(
            $this->show_bootcamp_enrollments_query($student, $bootcamp, $rows)
        )->additional([
            'meta' => $this->bootcamp_meta($bootcamp, $student, $rows)
        ]);
    }

    private function show_bootcamp_enrollments_query(
        $student,
        $bootcamp,
        $count
    ): CursorPaginator {
        return $this->show_bootcamp_enrollments_general_query(
            $student,
            $bootcamp
        )->cursorPaginate($count);
    }

    private function show_bootcamp_enrollments_general_query(
        Student $student,
        int $bootcamp
    ) {
        return $student
            ->enrollments()
            ->whereNotNull('bootcamp_id')
            ->where('bootcamp_id', $bootcamp)
            ->whereNull('package_id')
            ->latest('id');
    }

    private function bootcamp_meta($bootcamp, $student, $rows)
    {
        $enrollment = Enrollment::where('bootcamp_id', $bootcamp)->first();
        $res = [
            'bootcamp' => [
                'id' => $bootcamp,
                'name' => $enrollment->bootcamp_name ?? null
            ],
            'student' => [
                'id' => $student->id,
                'name' => $student->full_name,
                'email' => $student->email
            ],
            'completed' => $this->enrollmentRepo->completedBootcampEnrollmentCount(
                $bootcamp,
                $student->id
            ),
            'not completed' => $this->enrollmentRepo->notCompletedBootcampEnrollmentCount(
                $bootcamp,
                $student->id
            ),
            'total' => $this->allWithSearchWithOutPaginationCountBootcamp(
                $student,
                $bootcamp
            ),
            'range' => $this->calculateRangeForCursorForBootcamp(
                $rows,
                $student,
                $bootcamp
            )
        ];
        return $res;
    }

    private function allWithSearchWithOutPaginationCountBootcamp(
        $student,
        $bootcamp
    ) {
        return $this->show_bootcamp_enrollments_general_query(
            $student,
            $bootcamp
        )->count();
    }

    /**
     * @param $rows
     * @return array
     */
    private function calculateRangeForCursorForBootcamp(
        $rows,
        $student,
        $bootcamp
    ): array {
        $totalRecordsCount = $this->allWithSearchWithOutPaginationCountBootcamp(
            $student,
            $bootcamp
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->allWithSearchCountWithNextPageCursorBootcamp(
                    $cursor->id,
                    $student,
                    $bootcamp,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->allWithSearchCountWithPreviousPageCursorBootcamp(
                $cursor->id,
                $student,
                $bootcamp,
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

    private function allWithSearchCountWithNextPageCursorBootcamp(
        $id,
        $student,
        $bootcamp
    ) {
        return $this->show_bootcamp_enrollments_general_query(
            $student,
            $bootcamp
        )
            ->where('id', '>=', $id)
            ->count();
    }

    private function allWithSearchCountWithPreviousPageCursorBootcamp(
        $id,
        $student,
        $bootcamp
    ) {
        return $this->show_bootcamp_enrollments_general_query(
            $student,
            $bootcamp
        )
            ->where('id', '<=', $id)
            ->count();
    }

    /**
     * @param Enrollment $enrollment
     * @return AnonymousResourceCollection
     */
    public function showStudentEnrollmentAssignments(
        Enrollment $enrollment
    ): AnonymousResourceCollection {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }
        return StudentEnrollmentAssignmentResource::collection(
            $this->showStudentEnrollmentAssignmentsQuery($rows, $enrollment)
        )->additional([
            'meta' => $this->course_package_meta($enrollment, $rows)
        ]);
    }

    private function showStudentEnrollmentAssignmentsQuery(
        $count,
        Enrollment $enrollment
    ) {
        return $this->showStudentEnrollmentsassignmentsGeneralQuery(
            $enrollment
        )->cursorPaginate($count);
    }

    private function showStudentEnrollmentsassignmentsGeneralQuery(
        Enrollment $enrollment
    ) {
        return $enrollment
            ->studentAssignments()
            ->when(!is_null(request('search')), function (Builder $query) {
                $query->where(
                    fn (Builder $builder) => $builder
                        ->whereRelation(
                            'assignment',
                            'assignment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'assignment',
                            fn (Builder $builder) => $builder->whereRelation(
                                'topic',
                                'title',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                );
            })
            ->with(['results', 'assignment'])
            ->latest('id');
    }

    public function course_package_meta(Enrollment $enrollment, $rows)
    {
        // check if batch null
        if ($enrollment->batch != null) {
            $batch = [
                'id' => $enrollment->batch->id,
                'name' => $enrollment->batch->batch_date
            ];
        } else {
            $batch = null;
        }
        // check if package null
        if ($enrollment->package != null) {
            $package = [
                'id' => $enrollment->package->id,
                'name' => $enrollment->package->name
            ];
        } else {
            $package = null;
        }
        // check if bootcamp null
        if (
            $enrollment->bootcamp_id != null &&
            $enrollment->bootcamp_name != null
        ) {
            $bootcamp = [
                'bootcamp_id' => $enrollment->bootcamp_id,
                'bootcamp_name' => $enrollment->bootcamp_name
            ];
        } else {
            $bootcamp = null;
        }
        return [
            'course' => [
                'id' => $enrollment->course->id,
                'name' => $enrollment->course->course_name
            ],
            'package' => $package,
            'batch' => $batch,
            'bootcamp' => $bootcamp,
            'total_assignments' => $this->showStudentEnrollmentAssignmentsCount(
                $enrollment
            ),
            'total' => $this->showStudentEnrollmentAssignmentsCount(
                $enrollment
            ),
            'total_submitted' => $this->total_submitted($enrollment),
            'total_results' => $this->total_results($enrollment),
            'range' => $this->calculateRangeForCursorForEnrollmentAssignments(
                $rows,
                $enrollment
            )
        ];
    }

    private function showStudentEnrollmentAssignmentsCount(
        Enrollment $enrollment
    ): int {
        return $enrollment
            ->studentAssignments()
            ->when(!is_null(request('search')), function (Builder $query) {
                $query->where(
                    fn (Builder $builder) => $builder
                        ->whereRelation(
                            'assignment',
                            'assignment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'assignment',
                            fn (Builder $builder) => $builder->whereRelation(
                                'topic',
                                'title',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                );
            })
            ->count();
    }

    /**
     * @param Enrollment $enrollment
     * @return int
     */
    private function total_submitted(Enrollment $enrollment): int
    {
        return $enrollment
            ->studentAssignments()
            ->where(function ($query) {
                $query->where('status', StudentAssignment::STATUS_SUBMITTED);
            })
            ->when(!is_null(request('search')), function (Builder $query) {
                $query->where(
                    fn (Builder $builder) => $builder
                        ->whereRelation(
                            'assignment',
                            'assignment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'assignment',
                            fn (Builder $builder) => $builder->whereRelation(
                                'topic',
                                'title',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                );
            })
            ->count();
    }

    private function total_results($enrollment): int
    {
        return Result::query()
            ->where('latest', Result::ACTIVE)
            ->where('is_review_done', Result::REVIEW_DONE)
            ->when(!is_null(request('search')), function (Builder $query) {
                $query->whereRelation(
                    'student_assignment',
                    fn (Builder $query) => $query->where(
                        fn (Builder $builder) => $builder
                            ->whereRelation(
                                'assignment',
                                'assignment_code',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                            ->orWhereHas(
                                'assignment',
                                fn (Builder $builder) => $builder->whereRelation(
                                    'topic',
                                    'title',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                    )
                );
            })
            ->whereRelation(
                'student_assignment',
                fn (Builder $builder) => $builder->whereRelation(
                    'enrollment',
                    fn (Builder $builder) => $builder->where(
                        'id',
                        $enrollment->id
                    )
                )
            )
            ->count();
    }

    private function calculateRangeForCursorForEnrollmentAssignments(
        $rows,
        Enrollment $enrollment
    ) {
        $totalRecordsCount = $this->allWithSearchWithOutPaginationCountEnrollmentAssignment(
            $enrollment
        );
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->allWithSearchCountWithNextPageCursorEnrollmentAssignment(
                    $cursor->id,
                    $enrollment,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->allWithSearchCountWithPreviousPageCursorEnrollmentAssignment(
                $cursor->id,
                $enrollment,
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

    private function allWithSearchWithOutPaginationCountEnrollmentAssignment(
        $enrollment
    ) {
        return $this->showStudentEnrollmentsassignmentsGeneralQuery(
            $enrollment
        )->count();
    }

    private function allWithSearchCountWithNextPageCursorEnrollmentAssignment(
        $id,
        $enrollment
    ) {
        return $this->showStudentEnrollmentsassignmentsGeneralQuery($enrollment)
            ->where('id', '>=', $id)
            ->count();
    }

    private function allWithSearchCountWithPreviousPageCursorEnrollmentAssignment(
        $id,
        $enrollment
    ) {
        return $this->showStudentEnrollmentsassignmentsGeneralQuery($enrollment)
            ->where('id', '<=', $id)
            ->count();
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            'data.*.question_id' => [
                'required_with:data',
                'exists:enrollment_questions,id'
            ],
            'data.*.question_operator' => ['required_with:data', 'in:and,or'],
            'data.*.options' => ['required_with:data', 'array'],
            'data.*.options.*' => ['required_with:data', 'string']
        ])->validate();

        StudentCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');

        return apiResponse('', 'Student Csv file exporting started');
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function exportBooksForInternationalStudents(
        Request $request
    ): JsonResponse {
        Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            'data.*.question_id' => [
                'required_with:data',
                'exists:enrollment_questions,id'
            ],
            'data.*.question_operator' => ['required_with:data', 'in:and,or'],
            'data.*.options' => ['required_with:data', 'array'],
            'data.*.options.*' => ['required_with:data', 'string']
        ])->validate();

        InternationalStudentsBookCsvJob::dispatch(
            $request->all(),
            auth()->user()
        )->onQueue('default_medium');

        return apiResponse(
            '',
            'International students books csv file exporting started'
        );
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function export_with_enrollment_form(Request $request): JsonResponse
    {
        $requestData = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            'data.*.question_id' => [
                'required_with:data',
                'exists:enrollment_questions,id'
            ],
            'data.*.question_operator' => ['required_with:data', 'in:and,or'],
            'data.*.options' => ['required_with:data', 'array'],
            'data.*.options.*' => ['required_with:data', 'string']
        ])->validate();

        $filename =
            'enrollment-form-' . time() . request()?->user()->id . '.csv';

        $data['user_name'] = auth()->user()->full_name;
        $data['csv_from_listing'] = 'Enrollment Form';
        $data['subject1'] = 'Enrollment Form CSV Export Started';
        $data['subject2'] = 'Enrollment Form CSV Export file Download';
        $data['file_name'] = $filename;
        $data['path'] = Storage::disk('s3')->url(
            "exports/tmp/enrollments-form/{$filename}"
        );

        $this->excel
            ->queue(
                new StudentExportWithEnrollmentForm(
                    $this->studentRepo,
                    $requestData
                ),
                "exports/tmp/enrollments-form/{$filename}",
                's3'
            )
            ->chain([new EnrollmentFormCSVDownload(request()?->user(), $data)]);
        return apiResponse(
            '',
            'Enrollment Form Csv file exporting started',
            'success'
        );
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function activeStudent(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'student_ids' => ['required', 'array'],
            'student_ids.*' => ['exists:students,id'],
            'comment' => ['required', 'string']
        ])->validate();
        $studentIds = $request['student_ids'];
        $authId = auth()->user()->id;

        // Activate Students
        $data = $this->studentRepo->activate($request['student_ids']);
        $this->triggerStudentActivateEvent($request,'Student.Activate.AP');
        $this->addActivityLogsAndComments(
            $studentIds,
            $request,
            'student_activation_and_deactivation',
            Student::class,
            'student activated',
            1
        );
        $emails = Student::whereIn('id', $studentIds)->get()->toArray();
        foreach ($emails as $email) {
            $enrollments = Enrollment::where('student_id', $email['id'])->get();
            $enrollmentTypes = [];
            $enrollmentNames = [];
            
            if ($enrollments->count() > 0) {
        //         $packageEnrollment = $enrollments->where('type', 2)->where('package_id', '!=', null)->first();
        // if ($packageEnrollment) {
        //     $package = Package::find($packageEnrollment->package_id);
        //     if ($package) {
        //         $enrollmentTypes[] = 'Package';
        //         $enrollmentNames[] = $package->name;
        //     }
        // }
        // $bootcampEnrollment = $enrollments->where('type', 3)->where('bootcamp_id', '!=', null)->first();
        // if ($bootcampEnrollment) {
        //     $bootcamp = \Modules\Bootcamp\Entities\Bootcamp::find($bootcampEnrollment->bootcamp_id);
        //     if ($bootcamp) {
        //         $enrollmentTypes[] = 'Bootcamp';
        //         $enrollmentNames[] = $bootcamp->name;
        //     }
        // }

                foreach ($enrollments as $enrollment) {
                    if ($enrollment->type == 1 && $enrollment->course_id) {
                        $course = Course::find($enrollment->course_id);
                        if ($course) {
                            $enrollmentTypes[] = 'Course';
                            $enrollmentNames[] = $course->course_name;
                        }
                    } 
                    elseif ($enrollment->type == 3 && $enrollment->bootcamp_id) {
                        $bootcamp = \Modules\Bootcamp\Entities\Bootcamp::find($enrollment->bootcamp_id);
                        if ($bootcamp) {
                            $enrollmentTypes[] = 'Bootcamp';
                            $enrollmentNames[] = $bootcamp->name;
                        }
                    }
                    elseif ($enrollment->type == 2 && $enrollment->package_id) {
                        $package = Package::find($enrollment->package_id);
                        if ($package) {
                            $enrollmentTypes[] = 'Package';
                            $enrollmentNames[] = $package->name;
                        }
                    }
            }
        }
            // Create student data with enrollments to pass to email
            // $studentData = $email;
            $studentData['enrollment_types'] = $enrollmentTypes;
            $studentData['enrollment_names'] = $enrollmentNames;
            
            Mail::to($email['email'])->cc(env('ADMIN_EMAIL_ID'))->queue(
                new StatusActivated($request->get('status'),$email,$studentData)
            );
        }
        return apiResponse($data, 'Activated Successfully', statusCode: 200);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function deactivateStudent(Request $request): JsonResponse
    {
        Validator::make($request->all(), [
            'student_ids' => ['required', 'array'],
            'student_ids.*' => ['exists:students,id'],
            'comment' => ['required', 'string']
        ])->validate();

        $studentIds = $request['student_ids'];
        $authId = auth()->user()->id;

        // Deactivate Student
        $data = $this->studentRepo->deactivate($studentIds);
        $this->triggerStudentDeactivateEvent($request,'Student.Deactivate.AP');
        $this->addActivityLogsAndComments(
            $studentIds,
            $request,
            'student_activation_and_deactivation',
            Student::class,
            'student deactivated',
            0
        );

        // Deactivate Enrollments of the student
        $data2 = $this->enrollmentRepo->deactivate($studentIds);

        // remove students from edmingle side mapped with enrollement batches
        DeactivateStudentEdmingleBatches::dispatch($request?->all())->onQueue('default_medium');

        $emails = Student::whereIn('id', $studentIds)->get()->toArray();
        foreach ($emails as $email) {
            $enrollments = Enrollment::where('student_id', $email['id'])->get();
            $enrollmentTypes = [];
            $enrollmentNames = [];
            
            if ($enrollments->count() > 0) {
        //         $packageEnrollment = $enrollments->where('type', 2)->where('package_id', '!=', null)->first();
        // if ($packageEnrollment) {
        //     $package = Package::find($packageEnrollment->package_id);
        //     if ($package) {
        //         $enrollmentTypes[] = 'Package';
        //         $enrollmentNames[] = $package->name;
        //     }
        // }
        // $bootcampEnrollment = $enrollments->where('type', 3)->where('bootcamp_id', '!=', null)->first();
        // if ($bootcampEnrollment) {
        //     $bootcamp = \Modules\Bootcamp\Entities\Bootcamp::find($bootcampEnrollment->bootcamp_id);
        //     if ($bootcamp) {
        //         $enrollmentTypes[] = 'Bootcamp';
        //         $enrollmentNames[] = $bootcamp->name;
        //     }
        // }

                foreach ($enrollments as $enrollment) {
                    if ($enrollment->type == 1 && $enrollment->course_id) {
                        $course = Course::find($enrollment->course_id);
                        if ($course) {
                            $enrollmentTypes[] = 'Course';
                            $enrollmentNames[] = $course->course_name;
                        }
                    } 
                    elseif ($enrollment->type == 3 && $enrollment->bootcamp_id) {
                        $bootcamp = \Modules\Bootcamp\Entities\Bootcamp::find($enrollment->bootcamp_id);
                        if ($bootcamp) {
                            $enrollmentTypes[] = 'Bootcamp';
                            $enrollmentNames[] = $bootcamp->name;
                        }
                    }
                    elseif ($enrollment->type == 2 && $enrollment->package_id) {
                        $package = Package::find($enrollment->package_id);
                        if ($package) {
                            $enrollmentTypes[] = 'Package';
                            $enrollmentNames[] = $package->name;
                        }
                    }

                }
            }
            
            // Create student data with enrollments to pass to email
            // $studentData = $email;
            $studentData['enrollment_types'] = $enrollmentTypes;
            $studentData['enrollment_names'] = $enrollmentNames;
            Mail::to($email['email'])->cc(env('ADMIN_EMAIL_ID'))->queue(
                new StatusDeactivated($request->get('status'),$email,$studentData)
            );
        }
        return apiResponse(
            [$data, $data2],
            'Deactivated Successfully',
            statusCode: 200
        );
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function getStudentCounts(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
            'data.*.question_id' => [
                'required_with:data',
                'exists:enrollment_questions,id'
            ],
            'data.*.question_operator' => ['required_with:data', 'in:and,or'],
            'data.*.options' => ['required_with:data', 'array'],
            'data.*.options.*' => ['required_with:data', 'string']
        ])->validate();

        $activeStudent = $this->studentRepo->allWithSearchActiveCount(
            $data['data'] ?? []
        );
        $deactiveStudent = $this->studentRepo->allWithSearchDeactiveCount(
            $data['data'] ?? []
        );

        return apiResponse(
            [
                'active_student' => $activeStudent,
                'deactive_student' => $deactiveStudent
            ],
            'Successfull',
            200
        );
    }

    /**
     * @return JsonResponse
     */
    public function studentsDashboardData(): JsonResponse
    {
        return Cache::remember('dashboard.student.data', 60 * 30, function () {
            return apiResponse([
                'pie' => [
                    ['Section', 'Number'],
                    [
                        'Pending',
                        $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsPending()
                    ],
                    [
                        'Submitted',
                        $this->studentAssignmentRepo->totalStudentAssignmentsWhereStatusIsSubmittedAndEvaluated()
                    ]
                ],
                'students' => $this->studentRepo->topStudentsWithAssignmentPending()
            ]);
        });
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function sso_validation(Request $request): JsonResponse
    {
        $request->validate(['token' => 'required|string']);

        $student = Student::query()
            ->where('tmp_verification_token', $request->input('token'))
            ->first();

        if (
            is_null($student) ||
            is_null($student?->tmp_verification_token_expire_at) ||
            $student?->tmp_verification_token_expire_at->lt(now())
        ) {
            return response()->json(
                ['status' => 'error', 'message' => 'SSO Failed'],
                401
            );
        }
        $addressRequired = (
            empty($student->country) ||
            empty($student->country_id) ||
            empty($student->phone) ||
            empty($student->address) ||
            empty($student->city) ||
            (empty($student->state) && strtolower($student->country) == 'india') ||
            empty($student->pin_code)
        ) ? 'Y' : 'N';

        return response()->json([
            'status' => 'success',
            'message' => 'SSO verified',
            'data' => [
                'token' => $student->createToken($student->full_name)
                    ->plainTextToken,
                'addressRequired' => $addressRequired,
                'lms' => $student?->lms_id ? 'Y' : 'N',
                'enrollmentDataRequired' => $student->enrollment_form_filled_at
                    ? 'N'
                    : 'Y',
                'profileImage' =>
                $student?->image ??
                    'https://assignment-portal-uat.s3.ap-south-1.amazonaws.com/system/student/profile/profile.png',
                'userInfo' => [
                    'name' => $student->full_name,
                    'email' => $student->email,
                    'phone' => $student->phone
                ]
            ]
        ]);
    }

    /**
     * @throws Exception
     */
    public function edmingle_sso_validation(Request $request): JsonResponse
    {
        $request->validate(['token' => 'required|string']);

        // write the logic to validate the JWT token
        try {
            $token = JWT::decode($request->token, env('JWT_TOKEN_PUBLIC_KEY'), [
                'RS256'
            ]);
        } catch (Exception $e) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // check that the token has email and full_name
        if (
            !isset($token->email) ||
            !isset($token->iss) ||
            !isset($token->exp) ||
            !isset($token->iat)
        ) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // check that the token has not expired
        if (time() > $token->exp) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // check that the iss matches our expected value
        if ($token->iss !== env('JWT_TOKEN_EDMINGLE_ISSUER')) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        $student = Student::query()
            ->where('email', $token->email)
            ->first();

        // check if student exists
        if (is_null($student)) {
            return apiResponse('', 'Invalid Token', 'error', 401);
        }

        // vanillaForumAuthentication($student, uniqid('oas', true));

        $student->update(['last_login' => now()]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'token' => $student->createToken($student->full_name)
                    ->plainTextToken,
                'addressRequired' => is_null($student->address) ? 'Y' : 'N',
                'lms' => $student?->lms_id ? 'Y' : 'N',
                'enrollmentDataRequired' => $student->enrollment_form_filled_at
                    ? 'N'
                    : 'Y',
                'profileImage' =>
                $student?->image ??
                    'https://assignment-portal-uat.s3.ap-south-1.amazonaws.com/system/student/profile/profile.png',
                'userInfo' => [
                    'name' => $student->full_name,
                    'email' => $student->email,
                    'phone' => $student->phone
                ]
            ]
        ]);
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function loginAsStudent(Student $student): JsonResponse
    {
        if ($student->status != Student::ACTIVE) {
            throw ValidationException::withMessages([
                'message' => ['This Student is not Active for logging in!']
            ]);
        }

        $user = auth()->user();

        activity()
            ->causedBy($user)
            ->performedOn($student)
            ->withProperties([
                'student_email' => $student->email,
                'student_id' => $student->id,
                'user_email' => $user->email,
                'user_id' => $user->id
            ])
            ->event('Student Logged In!')
            ->log("{$user->email} logged in as student {$student->email}");

        $token =
            $student->id .
            Str::random(40) .
            Str::substr($student->full_name, 0, 2);
        $userId = auth()->user()->id;
        $student->update([
            'tmp_verification_token' => $token,
            'tmp_verification_token_expire_at' => now()->addMinutes(5)
        ]);

        return response()->json(['status' => 'success', 'token' => $token, 'admin_id' => $userId]);
    }

    /**
     * @param $id
     * @return JsonResponse
     */
    public function activity($id): mixed
    {
        if (!$this->studentRepo->findById($id)) {
            return apiResponse([], 'Student Not Found', 'error', 404);
        }
        return $this->logOfStudent(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']

        );
    }

    /**
     * @param Student $student
     * @return JsonResponse
     */
    public function bootcamps(Student $student): JsonResponse
    {
        return apiResponse(
            $student
                ->enrollments()
                ->whereNotNull('bootcamp_id')
                ->select(['bootcamp_id', 'bootcamp_name'])
                ->when(
                    \request()?->has('except') && \request()?->input('except'),
                    fn (Builder $builder) => $builder->where(
                        'bootcamp_id',
                        '!=',
                        \request()?->input('except')
                    )
                )
                ->get()
                ->unique('bootcamp_id')
                ->values()
                ->all()
        );
    }

    /**
     * @param Request $request
     * @param Student $student
     * @return JsonResponse
     * @throws RequestException
     */
    public function updateEmail(
        Request $request,
        Student $student
    ): JsonResponse {

        $validatedData = $request->validate([
            'email' => ['required', 'email', 'max:255', "unique:students,email,{$student->id}"],
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'country_id' => ['required', "exists:countries,id"],
            'comment' => ['string']
        ]);

        // check if the student has a kanboard id
        // if (!is_null($student->kanboard_id)) {
        //     $kanboardRequest = $this->updateUser([
        //         'id' => $student->kanboard_id,
        //         'username' => $validatedData['email'],
        //         'email' => $validatedData['email']
        //     ]);

        //     // check if the request was not successful
        //     if ($kanboardRequest->json()['result'] === false) {
        //         return apiResponse(
        //             [],
        //             'project management user email update unsuccessful',
        //             'error'
        //         );
        //     }
        // }

        // LMS id
        if (!is_null($student->lms_id)) {
            $country = Country::find($validatedData['country_id']);
            if ($country) {
                $edmingleCountry = EdmingleCountry::where('dial_code', '+' . $country->phone_code)->first();
            } else {
                $edmingleCountry = EdmingleCountry::where('dial_code', '+91')->first();
            }
            try {
                $client = new Client();
                $response = $client->request('POST', env('EDMINGLE_API_ENDPOINT') . 'organization/students/' . $student->lms_id, [
                    'headers' => [
                        'apikey' => env('EDMINGLE_API_KEY'),
                        'ORGID' => env('EDMINGLE_API_ORGID'),
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        'JSONString' => json_encode([
                            "email" => $validatedData['email'],
                            "name" => $validatedData['full_name'],
                            "contact_number" => $validatedData['phone'],
                            "contact_number_country_id" => $edmingleCountry->country_code_id
                        ]),
                    ],
                    'verify' => false,
                    'allow_redirects' => true
                ]);
                $responseBody = $response->getBody()->getContents();
                \Log::info($responseBody);
            } catch (QueryException $e) {
                if ($e->getCode() === 1062) {
                    // Handle unique constraint violation error
                    return apiResponse([], 'This email is already taken.', 'error', 422);
                } else {
                    // Handle other database errors
                    return apiResponse([], 'Database error occurred.', 'error', 500);
                }
            } catch (Exception $e) {
                if (app()->bound('sentry')) {
                    app('sentry')->captureException($e);
                }
                return apiResponse(
                    [],
                    'Please try after sometime. We are faceing problem to update in Edmingle: ' . getEdmingleMessasge($e->getMessage()),
                    'error',
                    422
                );
            }
        }

        // Activity Log
        $user = auth()->user();
        activity()
            ->causedBy($user)
            ->performedOn($student)
            ->withProperties([
                'student_email' => $student->email,
                'full_name' => $student->full_name,
                'phone'  => $student->phone,
                'country_id'  => $student->country_id,
            ])
            ->event('Student Record Upated!')
            ->log("Updated record from Email: {$student->email}, Name: {$student->full_name}, Phone: {$student->phone}, Country: {$student->countryRelation?->name}, Comment: {$validatedData['comment']}");

        // update student profile at lawsikho side
        $this->updateLawsikhoProfile($student, $validatedData);
        // update student profile at revenue side

        $this->updateRevenueProfile($student, $validatedData);
        if($validatedData['email'] != $student->email){
            $this->triggerEventForEmailUpdate($student, 'Email.Updated', $validatedData['email'], $validatedData['comment']);
        }else{
            $this->triggerEventforUpdate($student, 'Student.Profile.Updated', $validatedData['comment']);
        }

        // Student Record Update
        $student->update([
            'email' => $validatedData['email'],
            'full_name' => $validatedData['full_name'],
            'phone' => $validatedData['phone'],
            'country_id' => $validatedData['country_id'],
        ]);


        // Return Resonse
        return apiResponse([], 'Student email updated successfully');
    }

    /**
     * @param $request
     * @param $student
     * @return void
     */
    protected function attachTags($request, $student): void
    {
        if ($request->has('tags')) {
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $student->tags()->attach($newTag->id, []);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $student->tags()->attach($tag->id, []);
                }
            }
        }
    }

    /**
     * @param $request
     * @param $student
     * @return void
     */
    protected function syncTags($request, $student): void
    {
        if ($request->has('tags')) {
            $tagIds = collect([]);
            foreach ($request->tags as $item) {
                if ($item['key'] == 0) {
                    $newTag = $this->tagRepo->create([
                        'type' => Tag::STUDENT_TAG,
                        'name' => $item['value'],
                        'status' => Tag::ACTIVE,
                        'created_by' => auth()->user()->id
                    ]);
                    $tagIds->push($newTag->id);
                } elseif ($tag = $this->tagRepo->findById($item['key'])) {
                    $tagIds->push($tag->id);
                }
            }
            $student->tags()->sync($tagIds->all());
        }
    }

    private function package_meta($package)
    {
        $res = [
            'package' => [
                'id' => $package->id ?? null,
                'name' => $package->name ?? null
            ]
        ];
        return $res;
    }

    /**
     * This function will update stduent data at lawsikho side for both dashboard
     */
    public function updateLawsikhoProfile($student, $validatedData, $studentDashboard = null)
    {
        try {
            $countryCode = Country::whereId($validatedData['country_id'])->value('phone_code');

            $client = new Client();
            if ($studentDashboard) {
                $response = $client->request('POST', env('MAIN_APP_URL') . '/myprofile/update_user', [
                    'headers' => [
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        "email" => $student->email,
                        "new_email" => '',
                        "name" => $validatedData['name'],
                        "phone_number" => $validatedData['phone'],
                        "country_code" => $countryCode ? $countryCode : ''
                    ],
                ]);
                $responseBody = $response->getBody()->getContents();
            } else {
                $response = $client->request('POST', env('MAIN_APP_URL') . '/myprofile/update_user', [
                    'headers' => [
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        "email" => $student->email,
                        "new_email" => $validatedData['email'],
                        "name" => $validatedData['full_name'],
                        "phone_number" => $validatedData['phone'],
                        "country_code" => $countryCode ? $countryCode : ''
                    ],
                ]);
                $responseBody = $response->getBody()->getContents();
            }
        } catch (Exception $e) {
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }
            return apiResponse(
                [],
                'Please try after sometime. We are faceing problem to update in Lawsikho',
                'error',
                422
            );
        }
    }

    public function activeStudents()
    {
        return ActiveStudentResourse::collection(
            $this->studentRepo->activeStudentsWithSearch()
        )->additional([
            'meta' => ['total' => $this->studentRepo->allWithSearchActiveCount(
                $data['data'] ?? []
            )]
        ]);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function searchCity(): AnonymousResourceCollection
    {
        return SearchCityResource::collection(
            $this->studentRepo->searchcities()
        )->additional([
            'meta' => ['total' => $this->studentRepo->searchCitiesCount()]
        ]);
    }

    public function updateRevenueProfile($student, $validatedData, $studentDashboard = null)
    {

        try {
            $countryCode = Country::whereId($validatedData['country_id'])->value('phone_code');

            $client = new Client();
            if ($studentDashboard) {
                $response = $client->request('POST', env('REVENUE_API_GATEWAY') . '/update-by-ap', [
                    'headers' => [
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        "payee_email" => $student->email,
                        "registered_user_email" => '',
                        "registered_user_name" => $validatedData['name'],
                        "registered_user_phone" => $validatedData['phone'],
                        "registered_user_country_id" => $countryCode ? $countryCode : ''
                    ],

                ]);

                $responseBody = $response->getBody()->getContents();
            } else {
                $response = $client->request('POST', env('REVENUE_API_GATEWAY') . '/update-by-ap', [
                    'headers' => [
                        'Content-Type' => 'application/x-www-form-urlencoded',
                    ],
                    'form_params' => [
                        "payee_email" => $student->email,
                        "registered_user_email" => $validatedData['email'],
                        "registered_user_name" => $validatedData['full_name'],
                        "registered_user_phone" => $validatedData['phone'],
                        "registered_user_country_id" => $countryCode ? $countryCode : ''
                    ],
                ]);
                $responseBody = $response->getBody()->getContents();
            }
        } catch (Exception $e) {
            if (app()->bound('sentry')) {
                app('sentry')->captureException($e);
            }

            Mail::to('techteam@lawsikho.in')->send(new UpdateRevenueError($student->email));
            return apiResponse(
                [],
                'Please try after sometime. We are faceing problem to update in Revenue',
                'error',
                422
            );
        }
    }

    public function triggerEventForEmailUpdate($student, $event, $email, $comment)
    {
        $actionDescription = '"' . auth()->user()->full_name . '" have updated your email from "' . $student->email . '" to "' . $email . '"';
        event(new WebhookTriggered($event, [
            'type' => 'ap_profile_update',
            'actionType' => 'Your email has been updated',
            'actionDescription' => $actionDescription,
            'student' => $student,
            'newEmail' => $email,
            'display_json' => [
                "comment" => $comment,
                "description" => $actionDescription,
                "commented_by" => auth()->user()->full_name .' (' . auth()->user()->email . ')',
                "commented_at" => now()
            ]
        ]));
    }


    public function triggerEventForPasswordChange($student, $event)
    {
        event(new WebhookTriggered($event, [
            'type' => 'ap_profile_update',
            'actionType' => 'Student`s password has been changed',
            'actionDescription' => 'Password has been changed',
            'student' => $student,
            'display_json' => [
                "student_name" => $student->full_name
            ]
        ]));
    }

    public function triggerEventforUpdate($student, $event, $comment)
    {
        $actionDescription = '"' . auth()->user()->full_name . ' (' . auth()->user()->email . ')' . '" have updated student profile';
        event(new WebhookTriggered($event, [
            'type' => 'ap_profile_update',
            'actionType' => 'Student profile has been updated',
            'actionDescription' => $actionDescription,
            'student' => $student,
            'display_json' => [
               "comment" => $comment,
                "description" => $actionDescription,
                "commented_by" => auth()->user()->full_name .' (' . auth()->user()->email . ')',
                "commented_at" => now()
            ]
        ]));
    }
    public function triggerStudentActivateEvent($request,$event)
    {
        // dd($packageCourses);
        $students = Student::whereIn('id', $request['student_ids'])->get();

        // Create a collection of payloads for each student
        $studentPayloads = $students->map(function ($student) use ($event) {
            return [
                'type' => 'ap_profile_update',
                'actionType' => "Student Activated",
                'actionDescription' => 'Student Activated and student name is "' . $student->full_name . '"',
                'student' => $student,
                'enrollmentId' => " ",
                'timestamp' => now(),
                'display_json' => [
                    "student_name" => $student->full_name
                ]
            ];
        });
        
        // Dispatch the events
        $studentPayloads->each(function ($payload) use ($event) {  // Add use ($event) here to make it available in the closure
            event(new WebhookTriggered($event, $payload));
        });
        

        
    }

    public function triggerStudentDeactivateEvent($request,$event)
    {
        // dd($packageCourses);
        $students = Student::whereIn('id', $request['student_ids'])->get();

        // Create a collection of payloads for each student
        $studentPayloads = $students->map(function ($student) use ($event) {
            return [
                'type' => 'ap_profile_update',
                'actionType' => "Student Deactivated",
                'actionDescription' => '"' . $student->full_name . '" is Deactivated',
                'student' => $student,
                'enrollmentId' => " ",
                'timestamp' => now(),
                'display_json' => [
                    "student_name" => $student->full_name
                ]
            ];
        });
        
        // Dispatch the events
        $studentPayloads->each(function ($payload) use ($event) {  // Add use ($event) here to make it available in the closure
            event(new WebhookTriggered($event, $payload));
        });
        

        
    }

    // get the availability of the student
    public function getStudentAvailability(Student $student)
    {
        $availabilities = $student->weekdayAvailability;
        if($availabilities->isEmpty()){
            return response()->json([
                'status' => 'error',
                'message' => 'No availability marked by this student'
            ], 404);
        }
        
        $availability = $availabilities->groupBy('weekday_id')->map(function ($items){
            return $items->map(function ($item){
                return [
                    'start_time' => Carbon::parse($item->start_time)->format('H:i'),
                    'end_time' => Carbon::parse($item->end_time)->format('H:i'),
                ];
            });
        });

        $timezone = $availabilities->first()->timezone ?? 'Asia/Kolkata';

        return response()->json([
            'status' => 'success',
            'availability' => $availability,
            'timezone' => $timezone
        ]);
    }
}
