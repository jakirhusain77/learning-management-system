<?php

namespace Modules\AssignmentCSAT\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\AssignmentCSAT\Database\factories\AssignmentCSATFormReasonsFactory;
use Modules\AssignmentCSAT\Entities\AssignmentCSATFormReasons;

class AssignmentCSATFormReasons extends Model
{
    use HasFactory;

    protected $fillable = [];
    protected $table = 'assignment_csat_form_reasons';

    protected static function newFactory()
    {
        return AssignmentCSATFormReasonsFactory::new();
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATFormReasonsMapping(): HasMany
    {
        return $this->hasMany(
            AssignmentCSATFormReasonsMapping::class,
            'reason_id'
        );
    }

    /**
     * @return HasMany
     */
    public function children(): HasMany
    {
        return $this->hasMany(
            AssignmentCSATFormReasons::class,
            'parent_id',
            'id'
        );
    }
}
