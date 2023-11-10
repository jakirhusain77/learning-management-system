<?php

namespace Modules\Notification\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Notification\Database\factories\NotificationCommentFactory;
use Modules\Student\Entities\Student;

class NotificationComment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [];

    public const USER_TYPE_1 = 'admin';
    public const USER_TYPE_2 = 'student';

    protected $table = 'notification_comments';

    protected static function newFactory()
    {
        return NotificationCommentFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    /**
     * @return HasMany
     */
    public function children(): HasMany
    {
        return $this->hasMany(__CLASS__, 'parent_id', 'id');
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'created_by', 'id');
    }
}
