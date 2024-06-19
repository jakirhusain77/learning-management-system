<?php

namespace Modules\NPS\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NPSPackageData extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = "nps_package_data";
    
    protected static function newFactory()
    {
        // return \Modules\NPS\Database\factories\NPSPackageDataFactory::new();
    }
}
