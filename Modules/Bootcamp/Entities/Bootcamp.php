<?php

namespace Modules\Bootcamp\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\BookMaster\Entities\Book;
use Modules\Bootcamp\Database\factories\BootcampFactory;
use Modules\Enrollment\Entities\Enrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;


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

    /**
     * @param MorphMany
     */
    public function mappings()
    {
        return $this->morphMany('StudentDashboardJourneyStepsMapping::class', 'subject');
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
                    $query->where('id', 'like', '%' . $filters['search'] . '%')
                        ->orWhere('name', 'like', '%' . $filters['search'] . '%')
                        ->orWhereRelation(
                            'books',
                            'name',
                            'like',
                            '%' . $filters['search'] . '%'
                        )
                        ->orWhereRelation(
                            'books',
                            'sku',
                            'like',
                            '%' . $filters['search'] . '%'
                        );
                })
            )
            ->when(array_key_exists('bootcamp_id', $filters), function (
                Builder $query
            ) use ($filters) {
                $search = $filters["bootcamp_id"];
                return $query->whereIn(
                    'id',
                    (array) $search
                );
            });
    }
}
