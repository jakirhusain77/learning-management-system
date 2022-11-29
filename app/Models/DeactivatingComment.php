<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DeactivatingComment extends Model
{
    protected $table = 'deactivating_comments';
    
    public const ACTIVE = 1;
    public const DEACTIVE = 0;

    public function commentable()
    {
        return $this->morphTo();
    }
}
