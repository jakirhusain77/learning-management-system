<?php

namespace Modules\Student\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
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
     * @return LengthAwarePaginator
     */
    public function allWithSearch(
        $data,
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): LengthAwarePaginator {
        return $this->searchQuery($data, $relations)->paginate(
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
                    $this->checkCourseIds(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereIn('course_id', request('course_id'));
                    }
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->whereHas('package', function ($query) {
                            $query->whereIn('id', request('package_id'));
                        });
                    }
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->whereHas('batch', function ($query) {
                            $query->whereIn('id', request('batch_id'));
                        });
                    }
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
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereBetween('created_at', [
                            Carbon::make(
                                request('enrollment_created_date_from')
                            )?->subDay(),
                            Carbon::make(request('enrollment_created_date_to'))
                                ?->addDay()
                        ]);
                    }
                )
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
                        )?->subDay(),
                        Carbon::make(request('enrollment_form_filled_date_to'))
                            ?->addDay()
                    ]
                )
            )
            ->when($this->checkQuestion(1, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(1, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 1)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 1, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(2, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(2, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 2)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 2, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(3, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(3, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 3)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 3, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(4, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(4, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 4)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 4, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(5, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(5, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 5)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 5, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(6, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(6, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 6)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 6, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(7, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(7, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 7)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 7, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(8, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(8, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 8)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 8, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(9, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(9, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 9)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 9, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(10, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(10, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 10)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 10, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(11, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(11, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 11)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 11, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(12, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(12, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 12)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 12, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(13, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(13, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 13)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 13, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(14, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(14, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $query
                            ->where('question_id', 14)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 14, $question['options']);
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
                        $query
                            ->where('question_id', 15)
                            ->whereIn('answer', $question['options']);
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
                        $query
                            ->where('question_id', 16)
                            ->whereIn('answer', $question['options']);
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
                        $query
                            ->where('question_id', 17)
                            ->whereIn('answer', $question['options']);
                    } else {
                        $this->whereWithAnd($query, 17, $question['options']);
                    }
                });
            })
            ->when(
                !is_null(request('country')),
                fn(Builder $builder) => $builder->where(function($query){
                    $query->whereIn('country', request('country'));
                })
            )
            ->when(
                !is_null(request('state')),
                fn(Builder $builder) => $builder->where(function($query){
                    $query->whereIn('state', request('state'));
                })
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', '=', request('search'))
                        ->orWhere(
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
            ->with($relations)
            ->latest();
    }

    private function whereWithAndCountry(Builder $query, $countries)
    {
        // dump($countries);
        $query->whereNotNull('id');
        foreach ($countries as $item) {
            $query->where('students.country', 'LIKE', '%' . $item . '%');
        }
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
                'course_id.*' => ['required_with:ids', 'exists:courses,id']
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
                'date_format:Y-m-d',
                'after:enrollment_created_date_from'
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
                'date_format:Y-m-d',
                'after:enrollment_form_filled_date_from'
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
            $query->where('answer', 'LIKE', $item . '%');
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
                        '%' . request('search') . '%'
                    )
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
            ->limit(10)
            ->get($columns);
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
     * @param array $student_ids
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
}
