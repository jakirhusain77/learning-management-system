<?php

namespace Modules\Result\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Result\Database\factories\CourseFeaturedAssignmentMappingFactory;

class CourseFeaturedAssignmentMapping extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'course_featured_assignment_mapping';
    
    protected static function newFactory()
    {
        return CourseFeaturedAssignmentMappingFactory::new();
    }
}
