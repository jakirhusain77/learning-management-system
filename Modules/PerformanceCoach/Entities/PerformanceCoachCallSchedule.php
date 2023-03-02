<?php

namespace Modules\PerformanceCoach\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachCallScheduleFactory;
use Modules\PerformanceCoachCSAT\Entities\PerformanceCoachCSATForm;
use Modules\Student\Entities\Student;

class PerformanceCoachCallSchedule extends Model
{
    use HasFactory;

    public const ACTIVE = 1;
    public const DEACTIVE = 0;

    public const TYPE_WEEKLY = 1;
    public const TYPE_MONTHLY = 2;
    public const TYPE_STUDENT_BOOKED = 3;
    public const NEW_PERFORMANCE_COACH = 'N';
    public const OLD_PERFORMANCE_COACH = 'Y';

    public const STUDENT = 'student';
    public const PC = 'pc';

    protected static function newFactory(): PerformanceCoachCallScheduleFactory
    {
        return PerformanceCoachCallScheduleFactory::new();
    }

    /**
     * @param Builder $query
     * @param array $filters
     * @return Builder
     */
    public function scopeSearchAndFilter(
        Builder $query,
        array $filters
    ): Builder {
        return $query->when(
            $filters['search'] ?? false,
            fn(Builder $builder, $search) => $builder->where(function (
                Builder $query
            ) use ($search) {
                $query
                    ->whereRelation(
                        'student',
                        'id',
                        'LIKE',
                        '%' . $search . '%'
                    )
                    ->orWhereRelation(
                        'student',
                        'email',
                        'LIKE',
                        '%' . $search . '%'
                    )
                    ->orWhereRelation(
                        'student',
                        'full_name',
                        'LIKE',
                        '%' . $search . '%'
                    )
                    ->orWhereRelation(
                        'student',
                        'phone',
                        'LIKE',
                        '%' . $search . '%'
                    )
                    ->orWhereRelation(
                        'performanceCoach',
                        'full_name',
                        'LIKE',
                        '%' . request('search') . '%'
                    )
                    ->orWhereRelation(
                        'performanceCoach',
                        'email',
                        'LIKE',
                        '%' . request('search') . '%'
                    );
            })
        );
    }

    public function scopeFilterAndSearchForStudentCallHistory(
        Builder $query,
        array $requestData,
        $studentID
    ): Builder {
        return $query
            ->isPcAndStudentActive($studentID)
            ->searchAndFilter($requestData)
            ->when(
                array_key_exists('callType', $requestData) &&
                    $requestData['callType'] === 'onSchedule',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->onSchedule()
                )
            )
            ->when(
                array_key_exists('callType', $requestData) &&
                    $requestData['callType'] === 'missed',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->missedCall()
                )
            )
            ->when(
                array_key_exists('callType', $requestData) &&
                    $requestData['callType'] === 'slipped',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->slippedCall()
                )
            )
            ->when(
                array_key_exists('callType', $requestData) &&
                    $requestData['callType'] === 'upcoming',
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->upcomingCall()
                )
            )
            ->when(
                array_key_exists('callType', $requestData) &&
                    $requestData['callType'] === 'upcoming' &&
                    array_key_exists('upcomingCallDaysRange', $requestData) &&
                    $requestData['upcomingCallDaysRange'] > 0,
                fn(Builder $builder) => $builder->where(
                    'overdue_on',
                    '<=',
                    today()
                        ->addDays($requestData['upcomingCallDaysRange'])
                        ->format('Y-m-d')
                )
            )
            ->when(
                array_key_exists('callType', $requestData) &&
                    $requestData['callType'] === 'upcoming' &&
                    array_key_exists('upcomingCallDaysRange', $requestData) &&
                    $requestData['upcomingCallDaysRange'] == 0,
                fn(Builder $builder) => $builder->where(
                    'overdue_on',
                    '=',
                    today()->format('Y-m-d')
                )
            )
            ->filterWithCategoryAndSuspension($requestData)
            ->orderBy('id', 'ASC');
    }

    public function scopeFilterWithCategoryAndSuspension(
        Builder $query,
        array $requestData
    ): Builder {
        return $query
            ->when(
                !is_null($requestData['callCategory'] ?? null),
                fn(Builder $builder) => $builder->whereRelation(
                    'category',
                    'name',
                    'LIKE',
                    '%' . request('callCategory') . '%'
                )
            )
            ->when(
                !is_null($requestData['callSuspended'] ?? null),
                fn(Builder $builder) => $builder->whereRelation(
                    'suspended_category',
                    'name',
                    'LIKE',
                    '%' . $requestData['callSuspended'] . '%'
                )
            )
            ->when(
                !is_null(request('conflictCall')) &&
                    request('conflictCall') == 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    fn(Builder $builder) => $builder->whereHas(
                        'blocked_slots',
                        fn(Builder $builder) => $builder->whereExists(function (
                            $query
                        ) {
                            $query
                                ->select(DB::raw(1))
                                ->from('performance_coach_call_schedule_slots')
                                ->whereColumn(
                                    'performance_coach_call_schedule_slots.slot_id',
                                    '=',
                                    'performance_coach_block_slots.slot_id'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedule_slots.call_id',
                                    '=',
                                    'performance_coach_call_schedules.id'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedules.overdue_on',
                                    '>=',
                                    'performance_coach_block_slots.start_date'
                                )
                                ->whereColumn(
                                    'performance_coach_call_schedules.overdue_on',
                                    '<=',
                                    'performance_coach_block_slots.end_date'
                                );
                        })
                    )
                )
            )
            ->when(
                !is_null(request('conflictCall')) &&
                    request('conflictCall') == 'N',
                fn(Builder $builder) => $builder->whereHas(
                    'performanceCoach',
                    fn(Builder $builder) => $builder
                        ->whereHas(
                            'blocked_slots',
                            fn(Builder $builder) => $builder->whereExists(
                                function ($query) {
                                    $query
                                        ->select(DB::raw(1))
                                        ->from(
                                            'performance_coach_call_schedule_slots'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedule_slots.slot_id',
                                            '=',
                                            'performance_coach_block_slots.slot_id'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedule_slots.call_id',
                                            '=',
                                            'performance_coach_call_schedules.id'
                                        )
                                        ->whereColumn(
                                            'performance_coach_call_schedules.overdue_on',
                                            '<',
                                            'performance_coach_block_slots.start_date'
                                        )
                                        ->orWhereColumn(
                                            'performance_coach_call_schedules.overdue_on',
                                            '>',
                                            'performance_coach_block_slots.end_date'
                                        );
                                }
                            )
                        )
                        ->orWhereDoesntHave('blocked_slots')
                )
            );
    }

    /**
     * @param Builder $query
     * @return Builder
     */
    public function scopeOnSchedule(Builder $query): Builder
    {
        return $query->where(
            fn(Builder $query) => $query
                ->whereNotNull('call_initiated_on')
                ->whereColumn('overdue_on', '>=', 'call_initiated_on')
        );
    }

    /**
     * @param Builder $query
     * @return Builder
     */
    public function scopeMissedCall(Builder $query): Builder
    {
        return $query->where(
            fn(Builder $query) => $query
                ->whereNull('call_initiated_on')
                ->where('overdue_on', '<', today()->format('Y-m-d'))
        );
    }

    /**
     * @param Builder $query
     * @return Builder
     */
    public function scopeSlippedCall(Builder $query): Builder
    {
        return $query->where(
            fn(Builder $query) => $query
                ->whereNotNull('call_initiated_on')
                ->whereColumn('overdue_on', '<', 'call_initiated_on')
        );
    }

    /**
     * @param Builder $query
     * @return Builder
     */
    public function scopeUpcomingCall(Builder $query): Builder
    {
        return $query->where(
            fn(Builder $query) => $query
                ->whereNull('call_initiated_on')
                ->where('overdue_on', '>=', today()->format('Y-m-d'))
        );
    }

    /**
     * @param Builder $query
     * @param $studentID
     * @return Builder
     */
    public function scopeIsPcAndStudentActive(
        Builder $query,
        $studentID
    ): Builder {
        return $query
            ->where('status', '=', self::ACTIVE)
            ->where('student_id', '=', $studentID)
            ->whereRelation('student', 'status', '=', Student::ACTIVE);
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo
     */
    public function performanceCoach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performance_coach_id');
    }

    /**
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo
     */
    public function suspended_category(): BelongsTo
    {
        return $this->belongsTo(
            PerformanceCoachSuspendedCategory::class,
            'suspended_category_id'
        );
    }

    /**
     * @return HasOne
     */
    public function callOutcome(): HasOne
    {
        return $this->hasOne(
            PerformanceCoachCallOutcome::class,
            'pc_call_schedule_id'
        );
    }

    /**
     * @return HasMany
     */
    public function studentCsatForm(): HasMany
    {
        return $this->hasMany(PerformanceCoachCSATForm::class, 'call_id', 'id');
    }

    /**
     * @return belongsTo
     */
    public function slot(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachSlot::class, 'slot_id', 'id');
    }

    public function slots(): BelongsToMany
    {
        return $this->belongsToMany(
            PerformanceCoachSlot::class,
            'performance_coach_call_schedule_slots',
            'call_id',
            'slot_id'
        );
    }

    /**
     * @return belongsTo
     */
    public function range(): BelongsTo
    {
        return $this->belongsTo(PerformanceCoachRange::class, 'range_id', 'id');
    }
}
