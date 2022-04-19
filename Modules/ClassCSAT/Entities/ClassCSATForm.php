<?php

namespace Modules\ClassCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\ClassCSAT\Database\factories\ClassCSATFormFactory;
use Modules\Student\Entities\Student;

class ClassCSATForm extends Model
{
    use HasFactory;

    protected $fillable = [];

    protected $table = "class_csat_form";
    
    protected static function newFactory()
    {
        return ClassCSATFormFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
