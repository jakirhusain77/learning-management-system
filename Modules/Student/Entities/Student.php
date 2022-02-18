<?php

namespace Modules\Student\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;
use Modules\Student\Database\factories\StudentFactory;

class Student extends Model
{
    use HasFactory, HasApiTokens;

    public const PENDING = 0;
    public const DISABLED = 2;
    public const ACTIVE = 1;
    protected $guarded = [];

    protected static function newFactory()
    {
        return StudentFactory::new();
    }

    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'status' => 'integer',
        'email_verified_at' => 'datetime',
        'forum_token_time' => 'datetime',
        'last_login' => 'datetime'
    ];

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
