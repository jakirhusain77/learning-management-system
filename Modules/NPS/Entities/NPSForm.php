<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Database\factories\NPSFormFactory;
use Modules\Student\Entities\Student;

class NPSForm extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */

    public const SURVEY_TYPE_1 = 'one_month';
    public const SURVEY_TYPE_2 = 'completed';
    public const REASON_YES = 'Y';
    public const REASON_NO = 'N';
    protected $table = 'nps_form';
    protected $guarded = [];

    protected static function newFactory()
    {
        return NPSFormFactory::new();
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
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class);
    }

    /**
     * @return BelongsTo
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return HasMany
     */
    public function NPSFormReasonsMapping(): HasMany
    {
        return $this->hasMany(NPSFormReasonMaping::class, 'nps_id');
    }
}
