<?php

namespace Modules\CourseFaq\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\CourseFaq\Database\factories\CourseFaqFactory;

class CourseFaq extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseFaqFactory::new();
    }
}
