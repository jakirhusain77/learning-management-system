<?php

namespace Modules\StudentBookACall\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\StudentBookACall\Entities\BookACallUserEvent;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BookACallUserAvailability extends Model
{
    use HasFactory;

    public const SCHEDULE_DELETED = '0';
    public const SCHEDULE_ACTIVATED = '1';


    protected $casts = [
        'availabilities' => 'json',
    ];

    protected $fillable = [
        'user_id',
        'meeting_id',
        'schedule_id',
        'schedule_title',
        'availabilities',
        'timezone',
    ];

    public function events()
    {
        return $this->hasMany(BookACallMeeting::class, 'schedule_id', 'schedule_id');
    }

      /**
     * function for search CallAllocation Api
     */
    public function scopeCallAllocationSearch(Builder $query, array $filters): Builder
    {
        return $query->when($filters['search'] ?? false, function (Builder $builder) {
            $search = request('search');

            $builder->whereHas('events', function (Builder $query) use ($search) {

            })->orWhereHas('callers', function (Builder $query) use ($search) {
                $query->Where('event_title', 'LIKE', '%' . $search . '%');
            });
        });
    }
}
