<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Class\Database\factories\ClassCourseMappingFactory;
use Modules\Course\Entities\Course;

class ClassCourseMapping extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'class_course_mapping';

    protected static function newFactory()
    {
        return ClassCourseMappingFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classes(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function classCourseBatch(): HasMany
    {
        return $this->hasMany(ClassCourseBatch::class, 'class_course_mapping_id');
    }
}
