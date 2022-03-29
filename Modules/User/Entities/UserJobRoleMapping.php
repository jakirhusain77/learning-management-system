<?php

namespace Modules\User\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\JobRole\Entities\JobRole;
use Modules\User\Database\factories\UserJobRoleMappingFactory;

class UserJobRoleMapping extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected static function newFactory()
    {
        return UserJobRoleMappingFactory::new();
    }

    /**
     * @return HasOne
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * @return HasOne
     */
    public function job_role(): HasOne
    {
        return $this->hasOne(JobRole::class, 'job_role_id');
    }
}
