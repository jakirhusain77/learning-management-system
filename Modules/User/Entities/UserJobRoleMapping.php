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

    protected $guarded = [];

    protected static function newFactory()
    {
        return UserJobRoleMappingFactory::new();
    }

    
    public function user()
    {
        return $this->belongsTo(User::class);
    }

   
    public function job_role() 
    {
        return $this->belongsTo(JobRole::class, 'job_role_id');
    }
}
