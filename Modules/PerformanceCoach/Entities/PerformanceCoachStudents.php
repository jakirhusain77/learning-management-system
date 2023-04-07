<?php

namespace Modules\PerformanceCoach\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachStudentsFactory;
use Modules\Student\Entities\Student;

class PerformanceCoachStudents extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'performance_coach_students';

    public const ACTIVE = 1;
    public const PENDING = 2;
    public const DEACTIVE = 3;

    protected static function newFactory(): PerformanceCoachStudentsFactory
    {
        return PerformanceCoachStudentsFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performance_coach_id');
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function scopeSearchAndFilter(
        Builder $query,
        array $filters,
        $performanceCoachId
    ): Builder {
        return $query
            ->where('performance_coach_id', $performanceCoachId)
            ->whereRelation('student', 'status', '=', Student::ACTIVE)
            ->when(
                array_key_exists('allocationType', $filters) &&
                    $filters['allocationType'] === 'currentAllocation',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->where(
                        'status',
                        '=',
                        PerformanceCoachStudents::ACTIVE
                    );
                })
            )
            ->when(
                array_key_exists('allocationType', $filters) &&
                    $filters['allocationType'] === 'recentlyAdded',
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereNull('last_recently_added_visit')
                        ->where('status', PerformanceCoachStudents::ACTIVE);
                })
            )
            ->when(
                array_key_exists('search', $filters),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query
                        ->whereRelation(
                            'student',
                            'id',
                            'LIKE',
                            '%' . $filters['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . $filters['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . $filters['search'] . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            '%' . $filters['search'] . '%'
                        );
                })
            );
    }
}
