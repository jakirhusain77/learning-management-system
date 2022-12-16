<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Modules\Class\Database\factories\ClassOccurranceDateFactory;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\Student\Entities\Student;

class ClassOccurranceDate extends Model
{
    use HasFactory;

    public const SUCCESS = 'success';
    public const PENDING = 'pending';
    public const RUNNING = 'running';
    public const FAILED = 'failed';

    protected $guarded = [];
    protected $table = 'class_occurrance_date';

    protected static function newFactory()
    {
        return ClassOccurranceDateFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classes(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function class_csat_form(): HasMany
    {
        return $this->hasMany(ClassCSATForm::class, 'class_date_relation_id');
    }

    /**
     * @return HasMany
     */
    public function classParticipants(): HasMany
    {
        return $this->hasMany(ClassParticipants::class, 'timeMappingId');
    }

    /**
     * @return HasManyThrough
     */
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(
            Student::class,
            ClassParticipants::class,
            'timeMappingId', // Foreign key on classParticipants table...
            'id', // Foreign key on students table...
            'id', // Local key on classOccurranceDate table...
            'student_id' // Local key on classParticipants table...
        );
    }
}
