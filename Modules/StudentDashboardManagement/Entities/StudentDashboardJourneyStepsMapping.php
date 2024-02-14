<?php

namespace Modules\StudentDashboardManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Entities\Student;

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

    /**
     * return BelongsTo
     */
    public function steps() : BelongsTo
    {
        return $this->belongsTo(StudentDashboardJourneyStep::class, 'step_id');
    }
}
