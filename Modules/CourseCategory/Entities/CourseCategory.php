<?php

namespace Modules\CourseCategory\Entities;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Course\Entities\Course;
use Modules\CourseCategory\Database\factories\CourseCategoryFactory;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\Enrollment\Entities\Enrollment;

class CourseCategory extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_BOOTCAMP = 'Bootcamp';
    public const TYPE_COURSE = 'Course';
    public const ACTIVE = 1;
    public const DEACTIVE = 0;
    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseCategoryFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }

    /**
     * @return HasOne
     */
    public function criteria(): HasOne
    {
        return $this->hasOne(CourseCategoryCriteria::class, 'category_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'course_category_id');
    }

    /**
     * @return HasManyThrough
     */
    public function enrollments(): HasManyThrough
    {
        return $this->hasManyThrough(
            Enrollment::class,
            Course::class,
            'course_category_id',
            'course_id'
        );
    }

     /**
    * @param MorphMany
    */
    public function steps() : MorphMany
    {
        return $this->morphMany('StudentDashboardJourneyStep::class', 'stepable');
    }

    public function scopeWithSearchAndFilters(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use ($filters) {
                    $query->where('category_name', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn (Builder $builder) => $builder->where('status', $filters['status'])
            );
    }
}
