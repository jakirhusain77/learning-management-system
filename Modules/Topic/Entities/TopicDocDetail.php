<?php

namespace Modules\Topic\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Modules\Topic\Database\factories\TopicDocDetailFactory;

class TopicDocDetail extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return TopicDocDetailFactory::new();
    }
}
