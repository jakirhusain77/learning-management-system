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
            ->withSearchAndFilters(request()->all(), $data)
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
            ->whereIn('status', [Student::PENDING, Student::DISABLED])
            ->count();

        // $disabledStudent = $this->searchQuery($data, $relations)
        //     ->where('status', Student::DISABLED)
        //     ->count();

        return $pendingStudent;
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
                fn (Builder $builder) => $builder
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
                fn (Builder $builder) => $builder->where(function (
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
                fn (Builder $builder) => $builder->where(function (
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
                fn (Builder $builder) => $builder->whereIn(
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
        // Remove all token
        $students = Student::whereIn('id', $ids)->get();
        foreach ($students as $student) {
            $student->tokens()->delete();
        }

        // Update Student Table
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

   
    public function searchCities(
        array $columns = ['city']
    ): Collection {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->when(
                request('search') && request('search') !== '',
                function (Builder $builder) {
                    $searchTerm = mb_strtoupper(request('search')); // Convert search term to uppercase
                    $builder->where(function (Builder $query) use ($searchTerm) {
                        $query
                            ->where('id', 'LIKE', '%' . $searchTerm . '%')
                            ->orWhereRaw('UPPER(city) LIKE ?', ['%' . $searchTerm . '%']); // Case-insensitive search for city
                    });
                }
            )
            ->select('city') // Select only the city column
            ->distinct() // Ensure only distinct cities are returned
            ->latest('id')
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

  
    /**
     * @param array $columns
     * @return Collection
     */
    public function activeStudentsWithSearch(
        array $columns = [
            'id',
            'full_name',
            'reg_code',
            'email',
            'country_id',
            'phone']
    ): Collection {
                $offset = request('offset') ?? 0;
                $limit = request('limit') ?? 10;
                return $this->model
                    ::query()
                    ->when(
                        request('search') && request('search') !== '',
                        fn (Builder $builder) => $builder->where(function (
                            Builder $query
                        ) {
                            $query
                                ->where('id', 'LIKE', '%' . request('search') . '%')
                                ->orWhere(
                                    'full_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                                ->orWhere('email', 'LIKE', '%' . request('search') . '%')
                                ->orWhere('reg_code', 'LIKE', '%' . request('search') . '%');
                        })
                    )
                ->where('status', Student::ACTIVE)
                ->latest('id')
                ->offset($offset)
                ->limit($limit)
                ->get($columns);
    }
        public function searchCitiesCount(array $columns = []): int
        {
            return $this->model
                ::query()
                ->when(
                    request('search') && request('search') !== '',
                    function (Builder $builder) {
                        $searchTerm = mb_strtoupper(request('search')); // Convert search term to uppercase
                        $builder->where(function (Builder $query) use ($searchTerm) {
                            $query
                                ->where('id', 'LIKE', '%' . $searchTerm . '%')
                                ->orWhereRaw('UPPER(city) LIKE ?', ['%' . $searchTerm . '%']); // Case-insensitive search for city
                        });
                    }
                )
                ->distinct('city') // Ensure only distinct cities are counted
                ->count('city'); // Count the distinct cities
        }



}
