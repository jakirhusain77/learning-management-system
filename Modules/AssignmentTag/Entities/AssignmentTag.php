<?php

namespace Modules\AssignmentTag\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\AssignmentTag\Database\factories\AssignmentTagFactory;

class AssignmentTag extends Model
{
    use HasFactory, SoftDeletes;

    public const TagTypeBoth = 'both';
    public const TagTypeWritten = 'written';
    public const TagTypeSubjective = 'subjective';

    protected $guarded = [];

    protected static function newFactory()
    {
        return AssignmentTagFactory::new();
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
}
