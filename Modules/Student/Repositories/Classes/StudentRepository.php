<?php

namespace Modules\Student\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;
use Modules\Student\Repositories\Interfaces\StudentRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;

class StudentRepository extends BaseRepository implements
    StudentRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Student $model
     */
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @param $data
     * @return CursorPaginator
     */
    public function allWithSearch(
        $data,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($data, $relations)->cursorPaginate(
            $count,
            $columns
        );
    }

    private function searchQuery($data, $relations)
    {
        $data = collect($data);
        return $this->model
            ::query()
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('student_id'));
                })
            )
            ->when(
                !is_null(request('course_id')) &&
                    $this->checkCourseIds(request('course_id')) &&
                    is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder
                            ->whereNull('package_id')
                            ->whereIn('course_id', request('course_id'));
                    }
                )
            )
            ->when(
                !is_null(
                    request('package_id') &&
                        $this->checkPackageIds(request('package_id'))
                ),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->whereIn('package_id', request('package_id'));
                    }
                )
            )
            ->when(
                !is_null(request('course_id')) &&
                    $this->checkCourseIds(request('course_id')) &&
                    !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder
                            ->whereNull('package_id')
                            ->whereIn('course_id', request('course_id'))
                            ->whereIn('batch_id', request('batch_id'));
                    }
                )
            )
            ->when(
                !is_null(request('batch_id')) && is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder
                            ->whereNull('package_id')
                            ->whereIn('batch_id', request('batch_id'));
                    }
                    // function ($query) {
                    //     $query->whereHas('batch', function ($query) {
                    //         $query->whereIn('id', request('batch_id'));
                    //     });
                    // }
                )
            )
            ->when(
                !is_null(request('bootcamp_name')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn(
                            'bootcamp_id',
                            request('bootcamp_name')
                        );
                    }
                )
            )
            ->when(
                !is_null(request('is_batch_associated')) &&
                    request('is_batch_associated') == 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereNotNull('batch_id');
                    }
                )
            )
            ->when(
                !is_null(request('is_batch_associated')) &&
                    request('is_batch_associated') == 'N',
                fn(Builder $builder) => $builder
                    ->whereHas('enrollments')
                    ->whereNotIn(
                        'students.id',
                        Enrollment::query()
                            ->select('student_id')
                            ->distinct()
                            ->whereNotNull('batch_id')
                    )
            )
            ->when(!is_null(request('enrollment_form_filled')), function (
                Builder $builder
            ) {
                if (request('enrollment_form_filled') === 'Yes') {
                    $builder->whereNotNull('enrollment_form_filled_at');
                } else {
                    $builder->whereNull('enrollment_form_filled_at');
                }
            })
            ->when(
                !is_null(request('enrollment_created_date_from')) &&
                    !is_null(request('enrollment_created_date_to')) &&
                    $this->checkEnrollmentDate([
                        'enrollment_created_date_to' => request(
                            'enrollment_created_date_to'
                        ),
                        'enrollment_created_date_from' => request(
                            'enrollment_created_date_from'
                        )
                    ]),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereBetween('created_at', [
                            Carbon::make(
                                request('enrollment_created_date_from')
                            ),
                            Carbon::make(
                                request('enrollment_created_date_to')
                            )?->addDay()
                        ]);
                    }
                )
            )
            ->when(
                !is_null(request('student_created_date_from')) &&
                    !is_null(request('student_created_date_to')) &&
                    $this->checkStudentDate([
                        'student_created_date_to' => request(
                            'student_created_date_to'
                        ),
                        'student_created_date_from' => request(
                            'student_created_date_from'
                        )
                    ]),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    Carbon::make(request('student_created_date_from')),
                    Carbon::make(request('student_created_date_to'))?->addDay()
                ])
            )
            ->when(
                !is_null(request('enrollment_form_filled_date_from')) &&
                    !is_null(request('enrollment_form_filled_date_to')) &&
                    $this->checkEnrollmentFormFilledDate([
                        'enrollment_form_filled_date_to' => request(
                            'enrollment_form_filled_date_to'
                        ),
                        'enrollment_form_filled_date_from' => request(
                            'enrollment_form_filled_date_from'
                        )
                    ]),
                fn(Builder $builder) => $builder->whereBetween(
                    'enrollment_form_filled_at',
                    [
                        Carbon::make(
                            request('enrollment_form_filled_date_from')
                        ),
                        Carbon::make(
                            request('enrollment_form_filled_date_to')
                        )?->addDay()
                    ]
                )
            )
            ->when($this->checkQuestion(98, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(98, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 98, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 98, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(1, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(1, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 1, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 1, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(88, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(88, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 88, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 88, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(83, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(83, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 83, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 83, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(82, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(82, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 82, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 82, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(86, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(86, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 86, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 86, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(92, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(92, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 92, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 92, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(80, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(80, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 80, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 80, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(79, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(79, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 79, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 79, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(81, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(81, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 81, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 81, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(87, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(87, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 87, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 87, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(95, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(95, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 95, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 95, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(77, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(77, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 77, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 77, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(78, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(78, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 78, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 78, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(15, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(15, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 15, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 15, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(16, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(16, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 16, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 16, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(17, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(17, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 17, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 17, $question['options']);
                    }
                });
            })
            ->when(
                !is_null(request('country')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereIn('country', request('country'));
                })
            )
            ->when(
                !is_null(request('state')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->whereIn('state', request('state'));
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'reg_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhere(
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('is_active')) && request('is_active') == 1,
                fn(Builder $builder) => $builder->where('status', 1)
            )
            ->when(
                !is_null(request('enrollment_status')) &&
                    request('enrollment_status') == 1,
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->where('status', 1);
                    }
                )
            )
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param $data
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        $data,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($data, $relations)->count($columns);
    }

    /**
     * @param $data
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        $data,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($data, $relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param $data
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        $data,
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($data, $relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkCourseIds($data): bool
    {
        $validated = Validator::make(
            ['course_id' => $data],
            [
                'course_id' => ['array'],
                'course_id.*' => [
                    'required_with:course_id',
                    'exists:courses,id'
                ]
            ]
        )->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkPackageIds($data): bool
    {
        $validated = Validator::make(
            ['package_id' => $data],
            [
                'package_id' => ['array'],
                'package_id.*' => [
                    'required_with:package_id',
                    'exists:packages,id'
                ]
            ]
        )->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkEnrollmentDate($data): bool
    {
        $validated = Validator::make($data, [
            'enrollment_created_date_from' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ],
            'enrollment_created_date_to' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkStudentDate($data): bool
    {
        $validated = Validator::make($data, [
            'student_created_date_from' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ],
            'student_created_date_to' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkEnrollmentFormFilledDate($data): bool
    {
        $validated = Validator::make($data, [
            'enrollment_form_filled_date_from' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ],
            'enrollment_form_filled_date_to' => [
                'required',
                'date',
                'date_format:Y-m-d'
            ]
        ])->validate();

        return true;
    }

    /**
     * @param $question
     * @param Collection $data
     * @param $bool
     * @return mixed
     */
    private function checkQuestion($question, Collection $data, $bool): mixed
    {
        $filtered = $data->filter(function ($item) use ($question) {
            return $item['question_id'] == $question;
        });
        if ($bool === true) {
            return $filtered->first();
        }
        return count($filtered->all());
    }

    private function whereWithAnd(Builder $query, $questionId, $options)
    {
        $query->where('question_id', '=', $questionId);
        foreach ($options as $item) {
            $query->whereJsonContains('answer', $item);
        }
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param $data
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        $data,
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery($data, $relations)->get($columns);
    }

    /**
     * @param array $relations
     * @param $data
     * @return mixed
     */
    public function allWithSearchTotal($data, array $relations = []): mixed
    {
        return $this->searchQuery($data, $relations)->count();
    }

    /**
     * @param array $relations
     * @param $data
     * @return mixed
     */
    public function allWithSearchActiveCount(
        $data,
        array $relations = []
    ): mixed {
        return $this->searchQuery($data, $relations)
            ->where('status', Student::ACTIVE)
            ->count();
    }

    /**
     * @param array $relations
     * @param $data
     * @return mixed
     */
    public function allWithSearchDeactiveCount(
        $data,
        array $relations = []
    ): mixed {
        $pendingStudent = $this->searchQuery($data, $relations)
            ->where('status', Student::PENDING)
            ->count();

        $disabledStudent = $this->searchQuery($data, $relations)
            ->where('status', Student::DISABLED)
            ->count();

        return $pendingStudent + $disabledStudent;
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsWithCustomResponse(
        array $columns = ['id', 'full_name', 'email', 'phone', 'reg_code']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder
                    ->where('id', 'LIKE', '%' . request('search') . '%')
                    ->orWhere(
                        'full_name',
                        'LIKE',
                        '%' . '%' . request('search') . '%'
                    )
                    ->orWhere('email', 'LIKE', '%' . request('search') . '%')
                    ->orWhere('reg_code', 'LIKE', '%' . request('search') . '%')
            )
            ->limit(10)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudents(
        array $columns = ['id', 'full_name']
    ): Collection {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->latest('id')
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsCount(array $columns = []): int
    {
        return $this->model
            ::query()
            ->when(
                request('search') && request('search') !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->count();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchStudentsWithArray(
        array $columns = ['id', 'full_name']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get($columns);
    }

    /**
     * @param array $ids
     * @return int
     */
    public function activate(array $ids): int
    {
        return $this->model
            ::query()
            ->whereIn('id', $ids)
            ->update(['status' => Student::ACTIVE]);
    }

    /**
     * @param array $ids
     * @return int
     */
    public function deactivate(array $ids): int
    {
        return $this->model
            ::query()
            ->whereIn('id', $ids)
            ->update(['status' => Student::PENDING]);
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalStudentsForLastSpecificDays(int $days): int
    {
        return $this->model
            ::query()
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count();
    }

    /**
     * @return Collection
     */
    public function topStudentsWithAssignmentPending(): Collection
    {
        $limit = !is_null(request('rows')) ? request('rows') : 6;
        return $this->model
            ::query()
            ->select(['id', 'full_name'])
            ->withCount([
                'assignments as Pending' => function ($query) {
                    $query->where(
                        'student_assignments.status',
                        '=',
                        StudentAssignment::STATUS_ACTIVE
                    );
                },
                'assignments as Submitted' => function ($query) {
                    $query->where(
                        'student_assignments.status',
                        '=',
                        StudentAssignment::STATUS_SUBMITTED
                    );
                },
                'assignments as Total'
            ])
            ->limit($limit)
            ->orderByDesc('Pending')
            ->get();
    }

    /**
     * @return int
     */
    public function totalStudents(): int
    {
        return $this->model::all()->count();
    }

    /**
     * @param Builder $query
     * @param $questionId
     * @param $options
     * @return void
     */
    function whereWithOr(Builder $query, $questionId, $options): void
    {
        $query
            ->where('question_id', $questionId)
            ->whereJsonContains('answer', $options[0]);
        foreach ($options as $item) {
            $query->orWhereJsonContains('answer', $item);
        }
    }
}
