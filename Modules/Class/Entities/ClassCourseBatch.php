<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\CourseBatch\Entities\CourseBatch;

class ClassCourseBatch extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'class_course_batch';

    
    protected static function newFactory()
    {
        return \Modules\Class\Database\factories\ClassCourseBatchFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classCourseMapping(): BelongsTo
    {
        return $this->belongsTo(ClassCourseMapping::class,'class_course_mapping_id');
    }

     /**
     * @return BelongsTo
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class,'batch_id');
    }
}
