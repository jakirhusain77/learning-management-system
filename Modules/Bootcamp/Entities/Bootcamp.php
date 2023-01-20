<?php

namespace Modules\Bootcamp\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\BookMaster\Entities\Book;
use Modules\Bootcamp\Database\factories\BootcampFactory;
use Modules\Enrollment\Entities\Enrollment;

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

    /**
     * @return HasMany
     */
    public function booksMapping(): HasMany
    {
        return $this->hasMany(BootcampBook::class, 'bootcamp_id');
    }

    /**
     * @return HasMany
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'bootcamp_id');
    }
}
