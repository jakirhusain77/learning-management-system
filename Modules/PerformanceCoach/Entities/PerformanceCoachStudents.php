<?php

namespace Modules\PerformanceCoach\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\PerformanceCoach\Database\factories\PerformanceCoachStudentsFactory;

class PerformanceCoachStudents extends Model
{
    use HasFactory;

    protected static function newFactory(): PerformanceCoachStudentsFactory
    {
        return PerformanceCoachStudentsFactory::new();
    }
}
