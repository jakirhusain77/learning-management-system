<?php

namespace Modules\AssignmentTag\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\AssignmentTag\Database\factories\TagFactory;
use Spatie\Tags\Tag as SpatieTag;

class Tag extends SpatieTag
{
    use HasFactory, SoftDeletes;

    public const USER_TAG = 'user';
    public const ASSIGNMENT_TAG = 'assignment';
    public const ENROLLMENT_TAG = 'enrollment';
    public const STUDENT_TAG = 'student';
    public const ACTIVE = 1;
    public const DEACTIVE = 0;

    public static function getLocale(): string
    {
        return 'en';
    }

    protected static function newFactory()
    {
        return TagFactory::new();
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
