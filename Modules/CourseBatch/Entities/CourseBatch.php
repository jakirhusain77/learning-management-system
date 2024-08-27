<?php

namespace Modules\CourseBatch\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\CourseBatch\Database\factories\CourseBatchFactory;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Notification\Entities\BatchNotification;
use Modules\NPS\Entities\NPSForm;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\CourseBatch\Entities\EdmingleBatch;


class CourseBatch extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 1;
    public const STATUS_PENDING = 0;
    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseBatchFactory::new();
    }


    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            Cache::forget('all_batches');

            // Re-cache the data
            Cache::rememberForever('all_batches', function () {
                return self::select('id', 'batch_date')->get();
            });
        });

        static::deleted(function () {
            Cache::forget('all_batches');

            // Re-cache the data
            Cache::rememberForever('all_batches', function () {
                return self::select('id', 'batch_date')->get();
            });
        });
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasManyThrough
     */
    public function student_assignments(): HasManyThrough
    {
        return $this->hasManyThrough(
            StudentAssignment::class,
            Enrollment::class,
            'batch_id',
            'enrollment_id',
            'id',
            'id'
        );
    }

    /**
     * @return HasMany
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'batch_id');
    }

    /**
     * @return HasMany
     */
    public function npsform(): HasMany
    {
        return $this->hasMany(NPSForm::class, 'batch_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATForm(): HasMany
    {
        return $this->hasMany(AssignmentCSATForm::class, 'batch_id');
    }

    /**
     * @return HasMany
     */
    public function classCourseBatch(): HasMany
    {
        return $this->hasMany(ClassCourseBatch::class, 'batch_id');
    }

    /**
     * @return HasMany
     */
    public function batch_notification(): HasMany
    {
        return $this->hasMany(BatchNotification::class, 'batch_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'batch_id'
        );
    }

    /**
     * @return HasMany
     */
    public function edminlgeBatch(): HasMany
    {
        return $this->hasMany(
            EdmingleBatch::class,
            'batch_id'
        );
    }

    public function scopeWithSearchAndFilters(
        Builder $query,
        array $filters,

    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->where('course_batches.batch_date', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->where('course_batches.status', $filters['status']);
                })
            );
    }
}
