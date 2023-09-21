<?php

namespace Modules\Role\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Spatie\Permission\Models\Role as SpatieRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;


class Role extends SpatieRole
{
    use SoftDeletes;

    public const ACTIVE = 1;
    public const DEACTIVE = 0;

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
     * @return MorphOne
     */
    public function emailTemplate(): MorphOne
    {
        return $this->morphOne(EmailTemplate::class, 'model');
    }

    public function scopeWithSearchAndFilters(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->where('name', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->where('status', $filters['status']);
                })
            );
    }
}
