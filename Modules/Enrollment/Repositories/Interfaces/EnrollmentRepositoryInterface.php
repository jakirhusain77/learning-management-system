<?php

namespace Modules\Enrollment\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

interface EnrollmentRepositoryInterface
{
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
    ): CursorPaginator;

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithTotalSearch(array $relations = []): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function allWithActiveSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed;

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function allWithDeactiveSearch(
        array $columns = ['*'],
        array $relations = [],
        int $count = 15
    ): mixed;

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function allWithSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int;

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
    ): int;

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
    ): int;

    /**
     * @param array $columns
     * @param array $relations
     * @return Collection
     */
    public function internationalEnrollmentsSearchWithOutPagination(
        array $columns = ['*'],
        array $relations = []
    ): Collection;

    /**
     * @return int
     */
    public function total(): int;

    /**
     * @return int
     */
    public function active(): int;

    /**
     * @return int
     */
    public function deactive(): int;

    /**
     * @param array $ids
     * @return int
     */
    public function activate(array $ids): int;

    /**
     * @param array $ids
     * @return int
     */
    public function enrolldeactivate(array $ids): int;

    
    /**
     * @param array $student_ids
     * @return int
     */
    public function deactivate(array $student_ids): int;

    /**
     * @param array $ids
     * @param int $userId
     * @return int
     */
    public function updateCertifiedStatus(array $ids, int $userId): int;

    /**
     * @param array $ids
     * @return int
     */
    public function updateEnrollmentToUnCertifiedStatus(array $ids): int;

    /**
     * @param $enrollment_code
     * @return Model|null
     */
    public function findByEnrollmentCode($enrollment_code): ?Model;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchEnrollments(
        array $columns = ['id', 'enrollment_code']
    ): Collection;

    /**
     * @param array $columns
     * @return int
     */
    public function searchEnrollmentsCount(array $columns = []): int;

    /**
     * @param int $currentId
     * @param int $newId
     * @return int
     */
    public function updateTheCourseIdToNewId(int $currentId, int $newId): int;

    /**
     * @param int $currentId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function enrollmentsWithASpecificCourseId(
        int $currentId
    ): Collection;

    /**
     * @param int $courseId
     * @param int $batchId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function enrollmentsWithASpecificCourseIdAndBatchId(
        int $courseId,
        int $batchId
    ): Collection;

    /**
     * @param int $days
     * @return int
     */
    public function totalEnrollmentsForLastSpecificDays(int $days): int;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBootcamp(
        array $columns = ['id', 'bootcamp_id', 'bootcamp_name']
    ): Collection;

    /**
     * @param array $relations
     * @return mixed
     */
    public function searchBootcampCount(array $relations = []): mixed;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchBootcampWithArray(
        array $columns = ['bootcamp_id', 'bootcamp_name']
    ): Collection;

    /**
     * @param array $columns
     * @return Collection
     */
    public function searchEnrollmentsWithArray(
        array $columns = ['id', 'enrollment_code']
    ): Collection;

    /**
     * @param $package_id
     * @param $student_id
     * @return mixed
     */
    public function withBatchPackageCount($package_id, $student_id): mixed;

    /**
     * @param $package_id
     * @param $student_id
     * @return mixed
     */
    public function withOutBatchPackageCount($package_id, $student_id): mixed;

    /**
     * @param $bootcamp_id
     * @param $student_id
     * @return mixed
     */
    public function completedBootcampEnrollmentCount(
        $bootcamp_id,
        $student_id
    ): mixed;

    /**
     * @param $bootcamp_id
     * @param $student_id
     * @return mixed
     */
    public function notCompletedBootcampEnrollmentCount(
        $bootcamp_id,
        $student_id
    ): mixed;
}
