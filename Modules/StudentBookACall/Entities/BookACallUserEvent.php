<?php

namespace Modules\StudentBookACall\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookACallUserEvent extends Model
{
    use HasFactory;

    public const CANCELLED_EVENT = '0';
    public const ACTIVE_EVENT = '1';

    protected $fillable = [];



    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function availability()
    {
        return $this->belongsTo(BookACallUserAvailability::class, 'schedule_id', 'schedule_id');
    }

    /**
     * @return HasMany
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(BookACallMeeting::class, 'event_id', 'event_id');
    }
    // protected static function newFactory()
    // {
    //     return \Modules\StudentBookACall\Database\factories\BookACallUserEventFactory::new();
    // }
}
