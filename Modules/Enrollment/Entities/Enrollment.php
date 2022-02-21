<?php

namespace Modules\Enrollment\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Database\factories\EnrollmentFactory;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;

class Enrollment extends Model
{
    use HasFactory;

    public const PENDING = 0;
    public const ACTIVE = 1;
    public const NOT_CERTIFIED = 0;
    protected $guarded = [];

    protected static function newFactory()
    {
        return EnrollmentFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
