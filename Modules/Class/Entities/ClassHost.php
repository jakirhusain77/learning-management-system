<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassHost extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'class_host';
    
    protected static function newFactory()
    {
        return \Modules\Class\Database\factories\ClassHostFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classes(): BelongsTo
    {
        return $this->belongsTo(Classes::class,'class_id');
    }
}
