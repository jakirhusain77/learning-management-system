<?php

namespace Modules\EvaluatorCSAT\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Result\Entities\Result;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;

class EvaluatorCSATForm extends Model
{
    use HasFactory;

    public const STATUS_TYPE_1 = 'A';
    public const STATUS_TYPE_2 = 'P';
    public const STATUS_TYPE_3 = 'D';

    protected $table = 'evaluator_csat_form';

    protected $guarded = [];
    
    protected static function newFactory()
    {
        return \Modules\EvaluatorCSAT\Database\factories\EvaluatorCSATFormFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo
     */
    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class);
    }

    /**
     * @return BelongsTo
     */
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany
     */
    public function evaluatorCSATFormReasonMaping(): HasMany
    {
        return $this->hasMany(EvaluatorCSATFormReasonMaping::class,'csat_id');
    }
}
