<?php

namespace Modules\Enrollment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

class EnrollmentRepository extends BaseRepository implements
    EnrollmentRepositoryInterface
{
    /**
     * Enrollment Repository constructor.
     *
     * @param Enrollment $model
     */
    public function __construct(Enrollment $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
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

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('course_batch_id')),
                fn (Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn (Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))?->addDays()
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn (Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn (Builder $builder) => $builder->whereIn(
                    'package_id',
                    request('package_id')
                )
            )
            ->when(
                !is_null(request('status')),
                fn (Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('bootcamp_name')),
                fn (Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    request('bootcamp_name')
                )
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') == Enrollment::NORMAL_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') ==
                    Enrollment::PACKAGE_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') ==
                    Enrollment::PACKAGE_BATCH_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNotNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') ==
                    Enrollment::BOOTCAMP_ENROLLMENT,
                fn (Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNotNull('bootcamp_id')
                    ->whereNotNull('bootcamp_name')
            )
            ->when(
                !is_null(request('batch_migrate')),
                function (Builder $builder) {
                    return $builder->where('is_batch_migrated', request('batch_migrate'));
                }
            )
            ->when(
                !is_null(request('is_batch_assigned')) &&
                    request('is_batch_assigned') == Enrollment::BATCH_ASSIGNED,
                function (Builder $builder) {
                    return $builder->whereNotNull('batch_id');
                }
            )
            ->when(
                !is_null(request('is_batch_assigned')) &&
                request('is_batch_assigned') == Enrollment::BATCH_NOT_ASSIGNED,
                function (Builder $builder) {
                    return $builder->whereNull('batch_id');
                }
            )
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $searchTerm = '%' . request('search') . '%';
                    $query
                        ->where('enrollment_code', 'like', $searchTerm)
                        ->orWhereHas('student', function ($query) use ($searchTerm) {
                            $query->where('full_name', 'like', $searchTerm)
                                ->orWhere('email', 'like', $searchTerm)
                                ->orWhere('phone', 'like', $searchTerm);
                        })
                        ->orWhereHas('package', function ($query) use ($searchTerm) {
                            $query->where('name', 'like', $searchTerm);
                        });
                })
            )

            ->with($relations)
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->latest('id');
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithTotalSearch(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }

    public function allWithActiveSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed {
        return $this->searchQueryActive($relations);
    }

    private function searchQueryActive($relations)
    {
        return $this->searchQuery($relations)
            ->where('status', Enrollment::ACTIVE)
            ->count();
    }

    public function allWithDeactiveSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed {
        return $this->searchQueryDeactive($relations);
    }

    private function searchQueryDeactive($relations)
    {
        return $this->searchQuery($relations)
            ->where('status', Enrollment::PENDING)
            ->count();
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery($relations)->get($columns);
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
     * @return Collection
     */
    public function internationalEnrollmentsSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection {
        return $this->searchQuery($relations)
            ->whereRelation('student', 'country', '!=', 'india')
            ->get($columns);
    }

    /**
     * @return int
     */
    public function total(): int
    {
        return $this->model->all()->count();
    }

    /**
     * @return int
     */
    public function active(): int
    {
        return $this->model
            ::query()
            ->where('status', Enrollment::ACTIVE)
            ->get()
            ->count();
    }

    /**
     * @return int
     */
    public function deactive(): int
    {
        return $this->model
            ::query()
            ->where('status', Enrollment::PENDING)
            ->get()
            ->count();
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
            ->update(['status' => Enrollment::ACTIVE]);
    }

    /**
     * @param array $ids
     * @return int
     */
    public function enrolldeactivate(array $ids): int
    {
        return $this->model
            ::query()
            ->whereIn('id', $ids)
            ->update(['status' => Enrollment::PENDING]);
    }
    /**
     * @param array $student_ids
     * @return int
     */
    public function deactivate(array $student_ids): int
    {
        return $this->model
            ::query()
            ->whereIn('student_id', $student_ids)
            ->update(['status' => Enrollment::PENDING]);
    }

    /**
     * @param array $ids
     * @param int $userId
     * @return int
     */
    public function updateCertifiedStatus(array $ids, int $userId): int
    {
        return $this->model
            ::query()
            ->whereIn('id', $ids)
            ->update([
                'is_certified' => Enrollment::CERTIFIED,
                'certified_by' => $userId,
                'certified_datetime' => now()
            ]);
    }

    /**
     * @param array $ids
     * @return int
     */
    public function updateEnrollmentToUnCertifiedStatus(array $ids): int
    {
        return $this->model
            ::query()
            ->whereIn('id', $ids)
            ->update([
                'is_certified' => Enrollment::NOT_CERTIFIED,
                'certified_by' => null,
                'certified_datetime' => null
            ]);
    }

    /**
     * @param $enrollment_code
     * @return Model|null
     */
    public function findByEnrollmentCode($enrollment_code): ?Model
    {
        return $this->model
            ::query()
            ->where('enrollment_code', $enrollment_code)
            ->first();
    }

    /**
     * @param array $columns
     * @return \Illuminate\Support\Collection
     */
    public function searchEnrollments(
        array $columns = ['id', 'enrollment_code']
    ): \Illuminate\Support\Collection {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'enrollment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->where('enrollment_code', '!=', null)
            ->offset($offset)
            ->limit($limit)
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return int
     */
    public function searchEnrollmentsCount(array $columns = []): int
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'enrollment_code',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->where('enrollment_code', '!=', null)
            ->count();
    }

    /**
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheCourseIdToNewId(int $currentId, int $newId): int
    {
        return $this->model
            ::query()
            ->where('course_id', $currentId)
            ->update(['course_id' => $newId]);
    }

    /**
     * @param int $currentId
     * @return Collection
     */
    public function enrollmentsWithASpecificCourseId(int $currentId): Collection
    {
        return $this->model
            ::query()
            ->whereNotNull('package_id')
            ->where('course_id', '=', $currentId)
            ->get(['id', 'course_id', 'package_id', 'student_id']);
    }

    /**
     * @param int $courseId
     * @param int $batchId
     * @return Collection
     */
    public function enrollmentsWithASpecificCourseIdAndBatchId(
        int $courseId,
        int $batchId
    ): Collection {
        return $this->model
            ::query()
            ->where('course_id', '=', $courseId)
            ->where('batch_id', '=', $batchId)
            ->get(['id', 'course_id', 'package_id', 'student_id']);
    }

    /**
     * @param int $days
     * @return int
     */
    public function totalEnrollmentsForLastSpecificDays(int $days): int
    {
        return $this->model
            ::query()
            ->whereBetween('created_at', [
                today()->subDays($days),
                today()->addDays(1)
            ])
            ->count();
    }

    public function studentsWith(int $days)
    {
        return $this->model
            ::query()
            ->withCount([
                '' => function ($query) {
                    $query->where('created_at', '>=', now()->subDay());
                }
            ])
            ->orderBy('posts_count', 'DESC')
            ->get();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBootcamp(
    array $columns = ['id', 'bootcamp_id', 'bootcamp_name']
): Collection {
    $cacheKey = 'all_bootcamps';

    // Retrieve from cache or fetch from database if not cached
    $allBootcamps = Cache::rememberForever($cacheKey, function() use ($columns) {
        return $this->model::query()
            ->where('bootcamp_id', '!=', null)
            ->where('bootcamp_name', '!=', null)
            ->where('bootcamp_id', '!=', 0)
            ->groupBy('bootcamp_id')
            ->get($columns);
    });

    // Filter the results based on search query
    $filteredBootcamp = $allBootcamps
        ->when(
            !is_null(request('search')),
            fn($collection) => $collection->filter(function ($bootcamp) {
                $search = request('search');
                return stripos($bootcamp->id, $search) !== false ||
                    stripos($bootcamp->bootcamp_name, $search) !== false;
            })
        );

    return new Collection($filteredBootcamp->all());
}

    /**
     * @param array $relations
     * @return mixed
     */
    public function searchBootcampCount(array $relations = []): mixed
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'bootcamp_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->where('bootcamp_id', '!=', null)
            ->where('bootcamp_name', '!=', null)
            ->where('bootcamp_id', '!=', 0)
            ->groupBy('bootcamp_id')
            ->get();
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBootcampWithArray(
        array $columns = ['id', 'bootcamp_id', 'bootcamp_name']
    ): Collection {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    request('search')
                )
            )
            ->where('bootcamp_id', '!=', null)
            ->where('bootcamp_name', '!=', null)
            ->groupBy('bootcamp_id')
            ->get($columns);
    }

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchEnrollmentsWithArray(
        array $columns = ['id', 'enrollment_code']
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
            ->where('enrollment_code', '!=', null)
            ->get($columns);
    }

    /**
     * @param $package_id
     * @param $student_id
     * @return mixed
     */
    public function withBatchPackageCount($package_id, $student_id): mixed
    {
        return $this->model
            ::query()
            ->where('enrollments.package_id', $package_id)
            ->where('enrollments.student_id', $student_id)
            ->whereNull('enrollments.bootcamp_id')
            ->whereNull('enrollments.bootcamp_name')
            ->whereNotNull('enrollments.batch_id')
            ->count();
    }

    /**
     * @param $package_id
     * @param $student_id
     * @return mixed
     */
    public function withOutBatchPackageCount($package_id, $student_id): mixed
    {
        return $this->model
            ::query()
            ->where('enrollments.package_id', $package_id)
            ->where('enrollments.student_id', $student_id)
            ->whereNull('enrollments.bootcamp_id')
            ->whereNull('enrollments.bootcamp_name')
            ->whereNull('enrollments.batch_id')
            ->count();
    }

    /**
     * @param $bootcamp_id
     * @param $student_id
     * @return mixed
     */
    public function completedBootcampEnrollmentCount(
        $bootcamp_id,
        $student_id
    ): mixed {
        return $this->model
            ::query()
            ->where('enrollments.student_id', $student_id)
            ->whereNotNull('enrollments.bootcamp_id')
            ->whereNull('enrollments.package_id')
            ->where('enrollments.bootcamp_id', $bootcamp_id)
            ->where('enrollments.completed', Enrollment::COMPLETED)
            ->count();
    }

    /**
     * @param $bootcamp_id
     * @param $student_id
     * @return mixed
     */
    public function notCompletedBootcampEnrollmentCount(
        $bootcamp_id,
        $student_id
    ): mixed {
        return $this->model
            ::query()
            ->where('enrollments.student_id', $student_id)
            ->whereNotNull('enrollments.bootcamp_id')
            ->whereNull('enrollments.package_id')
            ->where('enrollments.bootcamp_id', $bootcamp_id)
            ->whereIn('enrollments.completed', [
                Enrollment::NOT_COMPLETED,
                null
            ])
            ->count();
    }
}
