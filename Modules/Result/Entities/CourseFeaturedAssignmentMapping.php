<?php

namespace Modules\Result\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Result\Database\factories\CourseFeaturedAssignmentMappingFactory;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\Topic;

class CourseFeaturedAssignmentMapping extends Model
{
    use HasFactory;

    protected $table = 'course_featured_assignment_mapping';

    public const ACTIVE = 1;
    public const INACTIVE = 0;
    
    protected static function newFactory()
    {
        return CourseFeaturedAssignmentMappingFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class,'result_id');
    }

     /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class,'course_id');
    }

    /**
     * @return BelongsTo
     */
    public function studentAssignment(): BelongsTo
    {
        return $this->belongsTo(StudentAssignment::class,'assignment_id');
    }

    /**
     * @return BelongsTo
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class,'topic_id');
    }

    /**
     * @return BelongsTo
     */
    public function courseBatch(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class,'batch_id');
    }
}
