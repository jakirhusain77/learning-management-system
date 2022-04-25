<?php

namespace Modules\AssignmentSendingLog\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\AssignmentSendingLog\Database\factories\AssignmentLogFactory;

class AssignmentLog extends Model
{
    use HasFactory;

    public const NORMAL = 'N';
    public const CSV = 'C';

    public const SENT = 'Sent';
    public const NOT_SENT = 'Not Sent';

    protected $guarded = [];
    protected $table = 'assignment_log';
    
    protected static function newFactory()
    {
        return AssignmentLogFactory::new();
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
    public function assignmentLogMapping() : HasMany
    {
        return $this->hasMany(AssignmentLogMapping::class, 'assignment_log_id');
    }

}
