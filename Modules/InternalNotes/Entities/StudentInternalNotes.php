<?php

namespace Modules\InternalNotes\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentInternalNotes extends Model
{
    use HasFactory, SoftDeletes;

    public const Active = 1;
    public const Deactive = 2;
    public const Pending = 3;
    public const Not_Edited = 4;
    public const Edited = 5;
    protected $guarded = [];
    protected $table = 'students_internal_notes';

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
