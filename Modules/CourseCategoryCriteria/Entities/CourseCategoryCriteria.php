<?php

namespace Modules\CourseCategoryCriteria\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\CourseCategoryCriteria\Database\factories\CourseCategoryCriteriaFactory;

class CourseCategoryCriteria extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseCategoryCriteriaFactory::new();
    }
}
