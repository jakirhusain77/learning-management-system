<?php

namespace Modules\ProjectManagement\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\ProjectManagement\Database\factories\ProjectCategoryFactory;

class ProjectCategory extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 1;
    public const STATUS_PENDING = 0;
    public const STATUS_DEACTIVE = 2;

    protected static function newFactory()
    {
        return ProjectCategoryFactory::new();
    }
}
