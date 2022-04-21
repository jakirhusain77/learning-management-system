<?php

namespace Modules\ClassCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\ClassCSAT\Database\factories\ClassCSATFormReasonMapingFactory;

class ClassCSATFormReasonMaping extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = "class_csat_form_reason_maping";
    
    protected static function newFactory()
    {
        return ClassCSATFormReasonMapingFactory::new();
    }
}
