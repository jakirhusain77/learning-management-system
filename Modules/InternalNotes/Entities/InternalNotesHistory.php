<?php

namespace Modules\InternalNotes\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternalNotesHistory extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;
    public const STATUS_DEACTIVE = 2;
    public const STATUS_PENDING = 0;

    protected $table = 'internal_notes_history';

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
