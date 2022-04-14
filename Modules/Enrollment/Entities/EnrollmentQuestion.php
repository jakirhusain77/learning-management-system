<?php

namespace Modules\Enrollment\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Enrollment\Database\factories\EnrollmentQuestionFactory;

class EnrollmentQuestion extends Model
{
    use HasFactory;

    public const ENROLLMENT_TYPE = 'enrollment';
    protected $guarded = [];

    protected static function newFactory()
    {
        return EnrollmentQuestionFactory::new();
    }

    /**
     * @return HasMany
     *
     */
    public function answer(): HasMany
    {
        return $this->hasMany(EnrollmentQuestionAnswer::class, 'question_id');
    }
}
