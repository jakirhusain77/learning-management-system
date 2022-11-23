<?php

namespace Modules\BookMaster\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BookCourseMapping extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected $table = "book_course_mapping";

    /**
     * @return BelongsTo
     */
    public function book_master(): BelongsTo
    {
        return $this->belongsTo(BookMaster::class);
    }

    /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
