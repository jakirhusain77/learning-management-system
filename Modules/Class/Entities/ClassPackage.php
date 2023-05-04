<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Class\Database\factories\ClassPackageFactory;
use Modules\Package\Entities\Package;

class ClassPackage extends Model
{
    use HasFactory;

    protected $guarded = [];
    protected $table = 'class_package';

    protected static function newFactory(): ClassPackageFactory
    {
        return ClassPackageFactory::new();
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
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }
}
