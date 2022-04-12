<?php

namespace Modules\InternalNotes\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class StudentInternalNotes extends Model
{
    use HasFactory, HasApiTokens;

    protected $guarded = [];
    const Active = 1;
    const Deactive = 2;
    const Pending = 3;

    protected $table = 'students_internal_notes';


    const Edited = 1;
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
}

