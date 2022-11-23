<?php

namespace Modules\Bootcamp\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\BookMaster\Entities\Book;

class BootcampBook extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'book_id');
    }

    /**
     * @return BelongsTo
     */
    public function bootcamp(): BelongsTo
    {
        return $this->belongsTo(Bootcamp::class, 'bootcamp_id');
    }
}
