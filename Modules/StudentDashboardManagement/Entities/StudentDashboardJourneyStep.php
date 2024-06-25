<?php

namespace Modules\StudentDashboardManagement\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class StudentDashboardJourneyStep extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [];
    protected $guarded = [];

    public const ACTIVE = 1;
    public const INACTIVE = 0;

    public const TYPE_BOOTCAMP = 3;
    public const TYPE_PACKAGE = 4;
    public const TYPE_COURSE = 2;
    public const TYPE_ALL = 1;
    public const TYPE_CATEGORY = 5;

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
        
                if ($value == 2 && isset($filters['courseCategoryId']) && !isset($filters['courseId'])) {
                    $query->where('type', StudentDashboardJourneyStep::TYPE_CATEGORY);
                    $query->where('stepable_id', $filters['courseCategoryId']);
                } elseif ($value == 2 && isset($filters['courseId'])) {
                    $query->where('type', StudentDashboardJourneyStep::TYPE_COURSE);
                    $query->where('stepable_id', $filters['courseId']);
                } else{
                    if($value == 2){
                        $query->where('type', StudentDashboardJourneyStep::TYPE_COURSE)
                        ->whereNull('stepable_id');
                    }
                }
                               
               if($value == 3 && isset($filters['bootcampId'])){
                    $query->where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP);
                    $query->where('stepable_id', $filters['bootcampId']);
                }else{
                    if($value == 3){
                        $query->where('type', StudentDashboardJourneyStep::TYPE_BOOTCAMP)
                        ->whereNull('stepable_id');
                    }
                }
                
                if($value == 4 && isset($filters['packageId'])){
                    $query->where('type', StudentDashboardJourneyStep::TYPE_PACKAGE);
                    $query->where('stepable_id', $filters['packageId']);
                }else{
                    if($value == 4){
                        $query->where('type', StudentDashboardJourneyStep::TYPE_PACKAGE)
                        ->whereNull('stepable_id');
                    }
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

    // public function scopeFilterForType($query, $filters)
    // {
    //     foreach ($filters as $key => $value) {
    //         switch ($key) {
    //             case 'type':
    //                 // Map filter values to their corresponding type constants
    //                 $typeMapping = [
    //                     1 => StudentDashboardJourneyStep::TYPE_ALL,
    //                     2 => StudentDashboardJourneyStep::TYPE_COURSE, // Default to TYPE_COURSE
    //                     3 => StudentDashboardJourneyStep::TYPE_BOOTCAMP,
    //                     4 => StudentDashboardJourneyStep::TYPE_PACKAGE,
    //                 ];

    //                 // Check if the filter value exists in the type mapping
    //                 if (isset($typeMapping[$value])) {
    //                     $type = $typeMapping[$value];
    //                     $query->where('type', $type);

    //                     // If type is for a course and courseCategoryId is set, switch to CATEGORY type
    //                     if ($type === StudentDashboardJourneyStep::TYPE_COURSE && isset($filters['courseCategoryId'])) {
    //                         $type = StudentDashboardJourneyStep::TYPE_CATEGORY;
    //                         $query->where('stepable_id', $filters['courseCategoryId']);
    //                     } elseif ($type === StudentDashboardJourneyStep::TYPE_BOOTCAMP && isset($filters['bootcampId'])) {
    //                         $query->where('stepable_id', $filters['bootcampId']);
    //                     } elseif ($type === StudentDashboardJourneyStep::TYPE_PACKAGE && isset($filters['packageId'])) {
    //                         $query->where('stepable_id', $filters['packageId']);
    //                     }
    //                 }
    //                 break;

    //             case 'is_draft':
    //                 // Apply filter based on is_draft value
    //                 $query->where('is_published', $value == 1 ? 0 : 1);
    //                 break;
    //         }
    //     }

    //     return $query;
    // }





}
