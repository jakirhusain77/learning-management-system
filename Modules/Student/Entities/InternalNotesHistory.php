<?php

namespace Modules\Student\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use Modules\Result\Entities\Result;
use Modules\Student\Database\factories\StudentFactory;

class InternalNotesHistory extends Model
{
    use HasFactory, HasApiTokens;

    
    protected $guarded = [];
    protected $table = 'internal_notes_history';

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // /**
    //  * @return BelongsTo
    //  */
    // public function updater(): BelongsTo
    // {
    //     return $this->belongsTo(User::class, 'updated_by');
    // }

    // /**
    //  * @return HasMany
    //  */
    // public function results(): HasMany
    // {
    //     return $this->hasMany(Result::class);
    // }
}
