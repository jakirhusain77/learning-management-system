<?php

namespace Modules\Result\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Result\Database\factories\ResultExerciseScoreFactory;

class ResultExerciseScore extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected static function newFactory()
    {
        return ResultExerciseScoreFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class);
    }
}
