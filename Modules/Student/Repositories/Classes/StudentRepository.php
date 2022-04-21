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
    ): Collection{
        return $this->searchQuery($data, $relations)->get($columns);
    }

    private function searchQuery($data, $relations)
    {
        $data = collect($data);
        return $this->model
            ::query()
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    'course_id',
                    '=',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('enrollment_created_date')) &&
                    $this->checkEnrollmentData(
                        request('enrollment_created_date')
                    ),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereDate(
                            'created_at',
                            Carbon::make(request('enrollment_created_date'))
                        );
                    }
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
            ->with($relations)
            ->latest();
    }

    /**
     * @param $data
     * @return bool
     */
    private function checkEnrollmentData($data): bool
    {
        $validated = Validator::make(
            ['date' => $data],
            ['date' => ['date', 'date_format:Y-m-d']]
        )->validate();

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
}
