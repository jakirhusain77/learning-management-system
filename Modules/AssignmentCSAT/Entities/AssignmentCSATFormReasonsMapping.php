<?php

namespace Modules\AssignmentCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\AssignmentCSAT\Database\factories\AssignmentCSATFormReasonsMappingFactory;

class AssignmentCSATFormReasonsMapping extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'assignment_csat_form_reasons_mapping';

    
    protected static function newFactory()
    {
        return AssignmentCSATFormReasonsMappingFactory::new();
    }

     /**
     * @return BelongsTo
     */
    public function assignmentCSATForm(): BelongsTo
    {
        return $this->belongsTo(AssignmentCSATForm::class,'csat_id');
    }

    /**
     * @return BelongsTo
     */
    public function assignmentCSATFormReasons(): BelongsTo
    {
        return $this->belongsTo(AssignmentCSATFormReasons::class,'reason_id');
    }
}
