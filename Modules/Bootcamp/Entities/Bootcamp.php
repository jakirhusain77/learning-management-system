<?php

namespace Modules\Bootcamp\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\BookMaster\Entities\Book;
use Modules\Bootcamp\Database\factories\BootcampFactory;

class Bootcamp extends Model
{
    use HasFactory;

    protected static function newFactory(): BootcampFactory
    {
        return BootcampFactory::new();
    }

    /**
     * @return BelongsToMany
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'bootcamp_books');
    }
}
