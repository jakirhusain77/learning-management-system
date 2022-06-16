<?php

namespace Modules\Topic\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Assignment\Entities\Assignment;
use Modules\Student\Entities\Student;
use Modules\Topic\Database\factories\StudentAssignmentVideoMappingFactory;

class StudentAssignmentVideoMapping extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'student_assignment_video_mapping';

    protected static function newFactory()
    {
        return StudentAssignmentVideoMappingFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function topicDocDetail(): BelongsTo
    {
        return $this->belongsTo(TopicDocDetail::class, 'topic_doc_details_id');
    }

    /**
     * @return BelongsTo
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'assignment_id');
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
