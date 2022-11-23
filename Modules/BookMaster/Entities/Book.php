<?php

namespace Modules\BookMaster\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Course\Entities\Course;

class Book extends Model
{
    use HasFactory;

    public const SEND_ABLE = 1;
    public const NOT_SEND_ABLE = 0;

    /**
     * @return BelongsToMany
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_books');
    }

    protected static function newFactory()
    {
        return \Modules\BookMaster\Database\factories\BookFactory::new();
    }
}
