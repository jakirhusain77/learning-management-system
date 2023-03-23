<?php

namespace Modules\BookDeliveryLog\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\BookMaster\Entities\Book;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Entities\Student;

class BookDeliveryLog extends Model
{
    use HasFactory;

    public const SENT = 1;
    public const NOT_SENT = 0;

    public const MANUAL = 1;
    public const SYSTEM = 0;

    public const DELIVERABLE = 1;
    public const NOT_DELIVERABLE = 0;

    public const NORMAL_COURSE = 'NORMAL COURSE';
    public const BOOTCAMP_COURSE = 'BOOTCAMP';

    public const IS_ADDITIONAL = 'IS ADDITIONAL';
    public const IS_NOT_ADDITIONAL = 'IS NOT ADDITIONAL';

    protected $table = 'book_delivery_log';

    /**
     * @return BelongsTo
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }
}
