<?php

namespace Modules\EmailTemplate\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\EmailTemplate\Database\factories\EmailTemplateFactory;

class EmailTemplate extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;
    public const STATUS_DEACTIVE = 0;
    public const STATUS_PENDING = 2;
    public const TYPE_COURSE_COMPLETION = 'CourseCompletion';
    public const TYPE_REGISTER = 'Register';
    public const MODEL_TYPE_ADMIN = 'User';
    public const MODEL_TYPE_STUDENT = 'Student';
    public const MODEL_TYPE_ROLE = 'Role';

    protected static function newFactory()
    {
        return EmailTemplateFactory::new();
    }

    /**
     * Get the parent model.
     * @return MorphTo
     */
    public function model(): MorphTo
    {
        return $this->morphTo();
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
