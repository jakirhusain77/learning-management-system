<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassExpert extends Model
{
    use HasFactory;


    protected $guarded = [];
    protected $table = 'class_expert';
    
    protected static function newFactory()
    {
        return \Modules\Class\Database\factories\ClassExpertFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classes(): BelongsTo
    {
        return $this->belongsTo(Classes::class,'class_id');
    }
}
