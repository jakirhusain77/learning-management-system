<?php

namespace Modules\StudentDashboardManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class StudentDashboardJourneyStep extends Model
{
    use HasFactory;

    protected $fillable = [];
    protected $guarded = [];

    public const ACTIVE = 1;
    public const INACTIVE = 0;

    public const TYPE_BOOTCAMP = 3;
    public const TYPE_PACKAGE = 4;
    public const TYPE_COURSE = 2;
    public const TYPE_ALL = 1;

    public const IS_PUBLISHED = 1;
    public const NOT_PUBLISHED = 0;

    
    protected static function newFactory()
    {
        return \Modules\StudentDashboardManagement\Database\factories\StudentDashboardJourneyStepFactory::new();
    }

    /**
     * Get the associated subject (Bootcamp, Course, or Package,Category).
     */
    public function stepable()
    {
        return $this->morphTo();
    }

    /**
     * @return HasMany
     */
    public function mappedSteps()
    {
        return $this->hasMany(StudentDashboardJourneyStepsMapping::class, 'step_id');
    }

    public function scopeFilterForType($query , $filters)
    {
        foreach($filters as $key => $value){
            switch($key) {
                case 'type':
                if($value == 1){
                    $query->where('type', StudentDashboardJourneyStep::TYPE_ALL);
                }
                if($value == 2){
                    $query->where('type', StudentDashboardJourneyStep::TYPE_COURSE);
                }
                if ($value == 2 && isset($filters['categoryId'])) {
                    $query->where('type', StudentDashboardJourneyStep::TYPE_COURSE);
                    $query->where('stepable_id', $filters['categoryId']);
                }
                if($value == 3){
                    $query->where('type', 3);
                }
                if($value == 4){
                    $query->where('type', 4);
                }
                break;
                case 'is_draft':
                    if ($value == 1) {
                        $query->where('is_published', 0);
                    }else{
                        $query->where('is_published', 1);
                    }
                    break;

            }
        }
        return $query;

    }

}
