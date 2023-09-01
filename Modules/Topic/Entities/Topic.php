<?php

namespace Modules\Topic\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Topic\Database\factories\TopicFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Topic extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return TopicFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany
     */
    public function docDetail(): HasMany
    {
        return $this->hasMany(TopicDocDetail::class, 'topic_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'topic_id'
        );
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
                    $query->where('title', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn (Builder $builder) => $builder->where('status', $filters['status'])
            );
    }
}
