<?php

namespace Modules\LawSikho\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ThirdPartyLog extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected static function newFactory()
    {
        return \Modules\LawSikho\Database\factories\ThirdPartyLogFactory::new();
    }
}
