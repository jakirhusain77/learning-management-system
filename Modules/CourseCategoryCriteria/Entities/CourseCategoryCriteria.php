<?php

namespace Modules\CourseCategoryCriteria\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategoryCriteria\Database\factories\CourseCategoryCriteriaFactory;

class CourseCategoryCriteria extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseCategoryCriteriaFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class);
    }
}
