<?php

namespace Modules\StudentDashboardManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\StudentDashboardManagement\Database\factories\StudentDashboardJourneyCommentFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentDashboardJourneyComment extends Model
{
    use HasFactory , SoftDeletes;

    protected $fillable = [];
    protected $guarded = [];

    public const FEEDBACK = 1;
    public const REASON = 2;

    
    protected static function newFactory()
    {
        return \Modules\StudentDashboardManagement\Database\factories\StudentDashboardJourneyCommentFactory::new();
    }

    /**
     * @return BelongsTo
     */

    public function mappedStep()
    {
        return $this->belongsTo(StudentDashboardJourneyStepsMapping::class, 'id');
    }
}
