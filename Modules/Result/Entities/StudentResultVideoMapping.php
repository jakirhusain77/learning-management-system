<?php

namespace Modules\Result\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Course\Entities\Course;

class StudentResultVideoMapping extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'student_result_video_mapping';


    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class,'student_id');
    }

     /**
     * @return BelongsTo
     */
    public function student_assignment(): BelongsTo
    {
        return $this->belongsTo(StudentAssignment::class, 'assignment_id');
    }

     /**
     * @return BelongsTo
     */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class,'evaluator_id');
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
    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class,'result_id');
    }

   
   
}
