<?php

namespace Modules\NPS\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Entities\NPSFormV2;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

class NPSFormRepository extends BaseRepository implements
    NPSFormRepositoryInterface
{

    private const END_TIME = ' 23:59:59';
    /**
     * UserRepository constructor.
     *
     * @param NPSForm $model
     */
    public function __construct(NPSFormV2 $model)
    {
        parent::__construct($model);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return LengthAwarePaginator
     */
    public function getList(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 3
    ): LengthAwarePaginator
    {
        return $this->model
            ->query()
            ->paginate($count);
    }

    /**
     * @param $id
     * @param $survey_type
     * @return mixed
     */
    public function getNPSData($id, $survey_type): mixed
    {
        return $this->model
            ::query()
            ->where('enrollment_id', $id)
            ->where('survey_type', $survey_type)
            ->count();
    }

    /**
     * @param $id
     * @param $course_id
     * @param $batch_id
     * @param $survey_type
     * @return mixed
     */
    public function checkIfDuplicate(
        $id,
        $survey_type,
        $course_id,
        $batch_id
    ): mixed
    {
        return $this->model
            ::query()
            ->where('student_id', $id)
            ->where('course_id', $course_id)
            ->where('batch_id', $batch_id)
            ->where('survey_type', $survey_type)
            ->count();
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
        int   $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery($relations)->cursorPaginate($count, $columns);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return CursorPaginator
     */
    public function allWithSearch1(
        array $columns = ['*'],
        array $relations = [],
        int   $count = 15
    ): CursorPaginator
    {
        return $this->searchQuery1($relations)->cursorPaginate($count, $columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount(
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)->count($columns);
    }

    /**
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchWithOutPaginationCount1(
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery1($relations)->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithNextPageCursor(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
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
    public function allWithSearchCountWithNextPageCursor1(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery1($relations)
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
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param int $id
     * @param array $columns
     * @param array $relations
     * @return int
     */
    public function allWithSearchCountWithPreviousPageCursor1(
        int   $id,
        array $columns = ['*'],
        array $relations = []
    ): int
    {
        return $this->searchQuery1($relations)
            ->where('id', '<=', $id)
            ->count($columns);
    }

    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal(array $relations = []): mixed
    {
        return $this->searchQuery($relations)->count();
    }


    /**
     * @param array $relations
     * @return mixed
     */
    public function allWithSearchTotal1(array $relations = []): mixed
    {
        return $this->searchQuery1($relations)->count();
    }


    /**
     * @param array|string[] $columns
     * @param array $relations
     * @return mixed
     */
    public function allWithoutPaginationSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed
    {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function graphSearch(
        array $columns = ['*'],
        array $relations = []
    ): mixed
    {
        return $this->searchQuery($relations)->get($columns);
    }

    /**
     * @param array|string[] $columns
     * @param array $relations
     * @param int $count
     * @return mixed
     */
    public function graphSearch1(
        array $columns = ['*'],
        array $relations = []
    ): mixed
    {
        return $this->searchQuery1($relations)->get($columns);
    }

    private function searchQuery($relations)
    {
        return $this->model
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                        // ->orWhereRelation(
                        //     'course',
                        //     'course_name',
                        //     'LIKE',
                        //     '%' . request('search') . '%'
                        // )
                        // ->orWhereRelation(
                        //     'batch',
                        //     'batch_date',
                        //     'LIKE',
                        //     '%' . request('search') . '%'
                        // );
                })
            )
            ->when(
                !is_null(request('reasons')),
                fn(Builder $builder) => $builder->where(
                    'reason',
                    request('reasons')
                )
            )
            ->when(
                !is_null(request('has_reason')),
                fn(Builder $builder) => $builder->where(
                    'reason',
                    '=',
                    request('has_reason')
                )
            )
            ->when(
                !is_null(request('up_rating')) && !is_null(request('down_rating')),
                fn(Builder $builder) => $builder->whereBetween(
                    'rating',
                    [
                        request('down_rating'),
                        request('up_rating')
                    ]
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . self::END_TIME
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . self::END_TIME
                ])
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'student',
                    fn(Builder $query) => $query->whereHas(
                        'enrollments',
                        fn(Builder $query) => $query->whereIn(
                            'course_id',
                            request('course_id')
                        )->where('type',Enrollment::NORMAL_ENROLLMENT)
                    )
                )
            )
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'student',
                    fn(Builder $query) => $query->whereHas(
                        'enrollments',
                        fn(Builder $query) => $query->whereIn(
                            'batch_id',
                            request('course_batch_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('bootcamp_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'student',
                    fn(Builder $query) => $query->whereHas(
                        'enrollments',
                        fn(Builder $query) => $query->whereIn(
                            'bootcamp_id',
                            request('bootcamp_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'student',
                    fn(Builder $query) => $query->whereHas(
                        'enrollments',
                        fn(Builder $query) => $query->whereIn(
                            'package_id',
                            request('package_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('reason_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'NPSFormReasonsMappingV2',
                    fn(Builder $builder) => $builder->whereIn(
                        'reason_id',
                        request('reason_id')
                    )
                )
            )
            ->when(
                !is_null(request('liked')),
                function (Builder $builder) {
                    $builder->whereHas('NPSFormReasonsMappingV2', function ($query) {
                        if (!is_null(request('liked'))) {
                            $likedIds = NPSFormReason::where('parent_id', NPSFormReason::LikeQuestionId)
                                ->whereIn('question', request('liked'))
                                ->pluck('id');
                            $query->whereIn('reason_id', $likedIds);
                        }
                    });
                }
            )
            ->when(
                !is_null(request('disliked')),
                function (Builder $builder) {
                    $builder->whereHas('NPSFormReasonsMappingV2', function ($query) {
                        if (!is_null(request('disliked'))) {
                            $dislikedIds = NPSFormReason::where('parent_id', NPSFormReason::DisLikeQuestionId)
                                ->whereIn('question', request('disliked'))
                                ->pluck('id');
                            $query->whereIn('reason_id', $dislikedIds);
                        }
                    });
                }
            )
            ->when(
                !is_null(request('nps_type_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'NPSFormReasonsMappingV2',
                    fn(Builder $builder) => $builder->whereIn(
                        'survey_type',
                        request('nps_type_id')
                    )
                )
            )
            ->with($relations)
            ->latest('id');
    }

    private function searchQuery1($relations)
    {
        return NPSForm
            ::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'course',
                            'course_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'batch',
                            'batch_date',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('reasons')),
                fn(Builder $builder) => $builder->where(
                    'reason',
                    request('reasons')
                )
            )
            ->when(
                !is_null(request('has_reason')),
                fn(Builder $builder) => $builder->where(
                    'reason',
                    '=',
                    request('has_reason')
                )
            )
            ->when(
                !is_null(request('up_rating')) && !is_null(request('down_rating')),
                fn(Builder $builder) => $builder->whereBetween(
                    'rating',
                    [
                        request('down_rating'),
                        request('up_rating')
                    ]
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . self::END_TIME
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . self::END_TIME
                ])
            )
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('reason_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'NPSFormReasonsMapping',
                    fn(Builder $builder) => $builder->whereIn(
                        'reason_id',
                        request('reason_id')
                    )
                )
            )
            ->with($relations)
            ->latest('id');
    }

    public function completed_enrollment(): mixed
    {
        $lms = '"lms_mcq":"Y"';
        return Enrollment::query()
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->where('package_id', '=', null)
            ->where('completed', 1)
            ->where('passing_criteria', 'LIKE', '%' . $lms . '%')
            ->where('mcq_completed', 1)
            ->count();
    }

    public function historical_date_range(): mixed
    {
        if (!is_null(request('historical_date_range'))) {
            $end1 = request('historical_date_range');
            if ($end1 == '7') {
                $cend = date('Y-m-d', strtotime("-" . $end1 . " day"));
            } elseif ($end1 == '30') {
                $cend = date('Y-m-d', strtotime("-" . $end1 . " day"));
            } elseif ($end1 == '90') {
                $cend = date('Y-m-d', strtotime("-" . $end1 . " day"));
            } elseif ($end1 == '180') {
                $cend = date('Y-m-d', strtotime("-" . $end1 . " day"));
            } elseif ($end1 == '360') {
                $cend = date('Y-m-d', strtotime("-" . $end1 . " day"));
            } else {
                $cend = date("Y-m-d");
            }
        } else {
            $cend = date("Y-m-d");
        }

        return Enrollment::query()
            ->when(
                !is_null($cend),
                fn(Builder $builder) => $builder->whereHas(
                    'first_assignment_send_log',
                    fn(Builder $builder) => $builder->where(
                        'first_assignment_send_at',
                        '<',
                        $cend
                    )
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->count();
    }
}
