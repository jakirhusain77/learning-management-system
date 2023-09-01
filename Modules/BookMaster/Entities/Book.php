<?php

namespace Modules\BookMaster\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookMaster\Database\factories\BookFactory;
use Modules\Course\Entities\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Book extends Model
{
    use HasFactory;

    public const SEND_ABLE = 1;
    public const NOT_SEND_ABLE = 0;

    protected static function newFactory(): BookFactory
    {
        return BookFactory::new();
    }

    /**
     * @return BelongsToMany
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_books');
    }

    /**
     * @return HasMany
     */
    public function course_book(): HasMany
    {
        return $this->hasMany(CourseBook::class, 'book_id');
    }

    /**
     * @return HasMany
     */
    public function bookDeliveryLogs(): HasMany
    {
        return $this->hasMany(BookDeliveryLog::class, 'book_id');
    }

    public function scopeWithSearchAndFilters(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use ($filters) {
                    $query->where('sku', 'like', '%' . $filters['search'] . '%')
                        ->orWhere('name', 'like', '%' . $filters['search'] . '%')
                        ->orWhereRelation(
                            'courses',
                            'course_name',
                            'like',
                            '%' . $filters['search'] . '%'
                        );
                })
            );
    }
}
