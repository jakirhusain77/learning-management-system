<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Student\Entities\Student;

class ClassParticipants extends Model
{
    use HasFactory;

    public const PENDING = 'P';
    public const ATTENDED = 'Y';
    public const ABSENT = 'N';

    public const ONN = 'Y';
    public const OF = 'N';


    protected $guarded = [];
    protected $table = 'class_participants';
    
    protected static function newFactory()
    {
        return \Modules\Class\Database\factories\ClassParticipantsFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classes(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    /**
     * @return BelongsTo
     */
    public function ClassOccurrenceDate(): BelongsTo
    {
        return $this->belongsTo(ClassOccurranceDate::class, 'timeMappingId');
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class,'student_id');
    }

    
}
