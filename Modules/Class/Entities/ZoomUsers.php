<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ZoomUsers extends Model
{
    use HasFactory;
    public const ACTIVE = 1;
    public const DEACTIVE = 0;

    protected $guarded = [];
    protected $table = 'zoom_users';
   
}
