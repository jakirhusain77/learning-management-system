<?php

namespace Modules\Package\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Course\Entities\Course;
use Modules\Package\Database\factories\PackageCourseMappingFactory;

class PackageCourseMapping extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return PackageCourseMappingFactory::new();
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
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
