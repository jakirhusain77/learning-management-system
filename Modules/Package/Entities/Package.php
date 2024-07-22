<?php

namespace Modules\Package\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Class\Entities\ClassPackage;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Database\factories\PackageFactory;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;


class Package extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected static function newFactory()
    {
        return PackageFactory::new();
    }


    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            Cache::forget('all_packages');

            // Re-cache the data
            Cache::rememberForever('all_packages', function () {
                return self::select('id', 'name')->get();
            });
        });

        static::deleted(function () {
            Cache::forget('all_packages');

            // Re-cache the data
            Cache::rememberForever('all_packages', function () {
                return self::select('id', 'name')->get();
            });
        });
    }


    /**
     * @return HasMany
     */
    public function courses(): HasMany
    {
        return $this->hasMany(PackageCourseMapping::class);
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATForm() : HasMany
    {
        return $this->hasMany(AssignmentCSATForm::class, 'package_id');
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'package_id');
    }

    /**
     * @return HasMany
     */
    public function classPackage(): HasMany
    {
        return $this->hasMany(ClassPackage::class,'package_id');
    }

    /**
    * @param MorphMany
    */
    public function mappings()
    {
        return $this->morphMany('StudentDashboardJourneyStepsMapping::class', 'subject');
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
                $query->where('name', 'like', '%' . $filters['search'] . '%');
            })
        );
            
        }

   
}
