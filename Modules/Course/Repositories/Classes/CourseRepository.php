<?php

namespace Modules\Course\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Assignment\Entities\Assignment;
use Modules\Course\Entities\Course;
use Modules\Course\Repositories\Interfaces\CourseRepositoryInterface;
use Modules\StudentAssignment\Entities\StudentAssignment;

class CourseRepository extends BaseRepository implements
    CourseRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param Course $model
     */
    public function __construct(Course $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchBootcampCourseWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryBootcamp($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchBootcampCourseCountWithNextPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryBootcamp($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchBootcampCourseCountWithPreviousPageCursor(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->searchQueryBootcamp($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function bootcampCourse(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): CursorPaginator {
        return $this->searchQueryBootcamp($relations)->cursorPaginate(
            $count,
            $columns
        );
    }

    private function searchQuery($relations)
    {
        return $this->model::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'course_name',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'category',
                            'category_name',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('status')),
                fn (Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('course_category')),
                fn (Builder $builder) => $builder->whereIn(
                    'course_category_id',
                    request('course_category')
                )
            )
            ->withCount(['enrollments', 'assignments'])
            ->with($relations)
            ->latest('id');
    }

    private function searchQueryBootcamp($relations)
    {
        return $this->model::query()
            ->where('course_type', Course::BOOTCAMP_COURSE)
            ->when(
                !is_null(request('status')),
                fn (Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('course_category')),
                fn (Builder $builder) => $builder->whereIn(
                    'course_category_id',
                    request('course_category')
                )
            )
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function (
                    Builder $query
                ) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'course_name',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'category',
                            'category_name',
                            'LIKE',
                            '%' . '%' . request('search') . '%'
                        );
                })
            )
            ->withCount(['enrollments', 'assignments'])
            ->with($relations)
            ->latest('id');
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCourses(
        array $columns = ['id', 'course_name']
    ): Collection {
        // Check if the cache exists, otherwise cache it
        $allCourses = Cache::rememberForever('all_courses', function () {
            return $this->model::query()
                ->where('status', Course::STATUS_ACTIVE)
                ->get();
        });
    
        // Apply filtering logic
        $filteredCourses = $allCourses
            ->when(
                !is_null(request('except')) && request()->input('except') > 0,
                fn($collection) => $collection->filter(function ($course) {
                    return $course->id != request()->input('except');
                })
            )
            ->when(
                !is_null(request('search')),
                fn($collection) => $collection->filter(function ($course) {
                    $search = request('search');
                    return stripos($course->id, $search) !== false ||
                        stripos($course->course_name, $search) !== false;
                })
            );
    
        // Return the final collection with specified columns
        return $filteredCourses->map(fn($course) => $course->only($columns));
    }
    

    /**
     * @param array $relations
     * @return mixed
     */
    public function searchCoursesCount(array $relations = []): mixed {
        // Check if the cache exists, otherwise cache it
        $allCourses = Cache::rememberForever('all_courses', function () {
            return $this->model::query()
                ->where('status', Course::STATUS_ACTIVE)
                ->get();
        });

        // Apply filtering logic
        $filteredCourses = $allCourses
            ->when(
                !is_null(request('search')),
                fn($collection) => $collection->filter(function ($course) {
                    $search = request('search');
                    return stripos($course->id, $search) !== false ||
                        stripos($course->course_name, $search) !== false;
                })
            );

        // Return the count of the filtered collection
        return $filteredCourses->count();
    }


    /**
     * @param array $columns
     * @return Collection
     */
    public function searchCoursesWithArray(
        array $columns = ['id', 'course_name']
    ): Collection {
        return $this->model::query()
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
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheCourseCategoriesToNew(
        int $currentId,
        int $newId
    ): int {
        return $this->model::query()
            ->where('course_category_id', $currentId)
            ->update(['course_category_id' => $newId]);
    }

    /**
     * @param int $count
     * @return CursorPaginator
     */
    public function coursesWithAssignmentCount(
        int $count = 15,
        array $columns = ['id', 'status', 'course_name', 'duration_days']
    ): CursorPaginator {
        return $this->coursesWithAssignmentCountQuery()->cursorPaginate(
            $count,
            $columns
        );
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCountForCourseIndexForAssignmentLibrary(
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->coursesWithAssignmentCountQuery($relations)->count(
            $columns
        );
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursorForCourseIndexForAssignmentLibrary(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->coursesWithAssignmentCountQuery($relations)
            ->where('id', '>=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursorForCourseIndexForAssignmentLibrary(
        int $id,
        array $columns = ['*'],
        array $relations = []
    ): int {
        return $this->coursesWithAssignmentCountQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    private function coursesWithAssignmentCountQuery()
    {
        return $this->model::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(
                    'course_name',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->with([
                'assignments' => function ($query) {
                    return $query
                        ->select('topic_id', 'course_id')
                        ->groupBy('topic_id');
                }
            ])
            ->latest('id');
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function coursesWithAssignmentCountTotal(
        array $relations = []
    ): mixed {
        return $this->model::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(
                    'course_name',
                    'LIKE',
                    '%' . request('search') . '%'
                )
            )
            ->with([
                'assignments' => function ($query) {
                    return $query
                        ->select('topic_id', 'course_id')
                        ->groupBy('topic_id');
                }
            ])
            ->count();
    }

    /**
     * @return Collection
     */
    public function topCoursesWithAssignmentPending(): Collection
    {
        $limit = !is_null(request('rows')) ? request('rows') : 6;
        return $this->model::query()
            ->select(['id', 'course_name'])
            ->withCount([
                'student_assignments as Total',
                'student_assignments as Pending' => function ($query) {
                    $query->where(
                        'student_assignments.status',
                        '=',
                        StudentAssignment::STATUS_ACTIVE
                    );
                },
                'student_assignments as Submitted' => function ($query) {
                    $query->where(
                        'student_assignments.status',
                        '=',
                        StudentAssignment::STATUS_SUBMITTED
                    );
                }
            ])
            ->limit($limit)
            ->orderByDesc('Total')
            ->get();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_course_bootcamp(array $relations = []): mixed
    {
        return $this->searchQueryBootcamp($relations)->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_active(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', Course::STATUS_ACTIVE)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_deactive(array $relations = []): mixed
    {
        return $this->searchQuery($relations)
            ->where('status', '=', Course::STATUS_PENDING)
            ->count();
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function total_assignment(array $relations = []): mixed
    {
        $result = $this->searchQuery($relations)->get();
        $res = 0;
        foreach ($result as $value) {
            $assignments = Assignment::where('course_id', $value->id)->first();
            if (!empty($assignments)) {
                $res++;
            }
        }
        return $res;
    }
}
