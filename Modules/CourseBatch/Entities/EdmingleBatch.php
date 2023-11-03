<?php

namespace Modules\CourseBatch\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Enrollment\Entities\Enrollment;

class EdmingleBatch extends Model
{
    use HasFactory;


    protected $guarded = [];

    /**
     * @return BelongsTo
     */
    public function enrollments()
    {
        return $this->hasMany(Enrollment::class, 'edmingle_batch_id');
    }

}
