<?php

namespace Modules\StudentAssignment\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Assignment\Entities\Assignment;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentAssignment\Database\factories\StudentAssignmentFactory;

class StudentAssignment extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;
    public const STATUS_SUBMITTED = 3;
    public const STATUS_PENDING = 2;
    public const STATUS_DEACTIVE = 0;
    protected $guarded = [];

    protected static function newFactory()
    {
        return StudentAssignmentFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return BelongsTo
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * @return BelongsTo
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
