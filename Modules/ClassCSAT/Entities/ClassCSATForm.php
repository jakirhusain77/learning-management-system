<?php

namespace Modules\ClassCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\ClassCSAT\Database\factories\ClassCSATFormFactory;
use Modules\Student\Entities\Student;

class ClassCSATForm extends Model
{
    use HasFactory;

    public const ACTIVE = 'A';
    public const DEACTIVE = 'D';

    protected $guarded = [];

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

    /**
     * @return HasMany
     */
    public function classCSATFormReasonMaping(): HasMany
    {
        return $this->hasMany(ClassCSATFormReasonMaping::class,'csat_id');
    }

    /**
     * @return BelongsTo
     */
    public function class_occurance_date(): BelongsTo
    {
        return $this->belongsTo(ClassOccurranceDate::class, 'class_date_relation_id');
    }
}
