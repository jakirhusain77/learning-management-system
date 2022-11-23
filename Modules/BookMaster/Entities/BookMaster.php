<?php

namespace Modules\BookMaster\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Course\Entities\Course;

class BookMaster extends Model
{
    use HasFactory;

    public const IS_SENT_1 = "Y";
    public const IS_SENT_2 = "N";

    protected $table = "book_master";

    /**
     * @return HasMany
     *
     */
    public function book_courses(): HasMany
    {
        return $this->hasMany(BookCourseMapping::class, 'book_id');
    }
}
