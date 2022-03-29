<?php

namespace Modules\JobRole\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\JobRole\Database\factories\JobRoleFactory;

class JobRole extends Model
{
    use HasFactory;

    // protected $fillable = [];

    protected static function newFactory()
    {
        return JobRoleFactory::new();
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

    // public function users(): HasMany
    // {
    //     return $this->HasMany(UserJobRoleMapping::class, 'job_role_id');
    // }
}
