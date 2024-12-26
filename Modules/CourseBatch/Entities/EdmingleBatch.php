<?php

namespace Modules\CourseBatch\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Course\Entities\Course;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\CourseBatch\Entities\CourseBatch;


class EdmingleBatch extends Model
{
    use HasFactory,SoftDeletes;
    public const ACTIVE = 1;
    public const DEACTIVE = 0;

    protected $guarded = [];

    /**
     * @return BelongsTo
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'edmingle_batch_id');
    }

    /**
     * @return BelongsTo
     */

     public function batches()
     {
        return $this->belongsTo(CourseBatch::class,'batch_id', 'id');
     }

     /**
     * @return BelongsTo
     */

     public function courses()
     {
        return $this->belongsTo(Course::class,'course_id', 'id');
     }
}
