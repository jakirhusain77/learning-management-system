<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NPSCourseData extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = 'nps_course_data';
    
    protected static function newFactory()
    {
        // return \Modules\NPS\Database\factories\NPSCourseDataFactory::new();
    }
}
