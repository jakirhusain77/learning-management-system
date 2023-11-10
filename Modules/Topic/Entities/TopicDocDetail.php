<?php

namespace Modules\Topic\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Topic\Database\factories\TopicDocDetailFactory;

class TopicDocDetail extends Model
{
    use HasFactory,SoftDeletes;

    protected $guarded = [];

    protected static function newFactory()
    {
        return TopicDocDetailFactory::new();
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
     * @return BelongsTo
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /**
     * @return HasMany
     */
    public function studentAssignmentVideoMapping(): HasMany
    {
        return $this->hasMany(StudentAssignmentVideoMapping::class,'topic_doc_details_id');
    }
}
