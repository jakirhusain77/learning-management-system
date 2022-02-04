<?php

namespace Modules\CourseCriteria\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\CourseCriteria\Database\factories\CourseCriteriaFactory;

class CourseCriteria extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseCriteriaFactory::new();
    }
}
