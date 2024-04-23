<?php

namespace Modules\StudentDashboardManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Entities\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Package\Entities\Package;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;

class StudentDashboardJourneyStepsMapping extends Model
{
    use HasFactory;

    protected $fillable = [];
    protected $guarded = [];

    public const COMPLETED = 1;
    public const NOT_COMPLETED = 0;

    public $table = 'student_dashboard_journey_steps_mapping';

    
    protected static function newFactory()
    {
        return \Modules\StudentDashboardManagement\Database\factories\StudentDashboardJourneyStepsMappingFactory::new();
    }

     /**
     * Get the associated subject (Bootcamp, Course, or Package,Category).
     */
    public function subject()
    {
        return $this->morphTo();
    }
    
    /**
     * return BelongsTo
     */
    public function students() : BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

   public function steps()
   {
    return $this->belongsTo(StudentDashboardJourneyStep::class, 'step_id');
   }

   /**
    * return BelongsTo
    */

    public function enrollment() : BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * @params hasMany
     */
    public function comments()
    {
        return $this->hasMany(StudentDashboardJourneyComment::class, 'step_mapping_id');
    }

    /**
     * @params Builder $query
     * @param array $filters
     * @return Builder
     */
    public function scopeSearchandFilter(
        Builder $query,
        array $filters
    ): Builder {
        return $query
            ->when(
                isset($filters['search']) && $filters['search'] != '',
                function (Builder $query) use ($filters) {
                    return $query->whereHas('students', function ($query) use ($filters) {
                        $searchTerm = '%' . $filters['search'] . '%';
                        $query->where('id', 'LIKE', $searchTerm)
                            ->orWhere('full_name', 'LIKE', $searchTerm)
                            ->orWhere('email', 'LIKE', $searchTerm)
                            ->orWhere('phone', 'LIKE', $searchTerm);
                    });
                }
            )
            ->when(
                isset($filters['course_id']) && $filters['course_id'] != '',
                function (Builder $query) use ($filters) {
                    return $query->whereHasMorph(
                        'subject',
                        [Course::class],   
                         function ($query, $type) use ($filters) {
                        $query->whereIn('id', $filters['course_id']);
                    });  
                }
            )
            ->when(
                isset($filters['package_id']) && $filters['package_id'] != '',
                function (Builder $query) use ($filters) {
                    return $query->whereHasMorph(
                        'subject',
                        [Package::class],   
                         function ($query, $type) use ($filters) {
                        $query->whereIn('id', $filters['package_id']);
                    });  
                }
            )
            ->when(
                isset($filters['bootcamp_id']) && $filters['bootcamp_id'] != '',
                function (Builder $query) use ($filters) {
                    return $query->whereHasMorph(
                        'subject',
                        [Bootcamp::class],   
                         function ($query, $type) use ($filters) {
                        $query->whereIn('id', $filters['bootcamp_id']);
                    });  
                }
            )
            ->when(
                isset($filters['course_batch_id']) && $filters['course_batch_id'] != '',
                function (Builder $query) use ($filters) {
                    return $query->whereHas(
                        'students',
                        function ($query) use ($filters) {
                            $query->whereHas(
                                'enrollment',
                                function ($query) use ($filters) {
                                    $query->whereHas(
                                        'batch',
                                        function ($query) use ($filters) {
                                            $query->whereIn(
                                                'id',
                                                $filters['course_batch_id']);
                                        });
                                }
                            );
                        }
                    );
                }
            );
    }
    
}
