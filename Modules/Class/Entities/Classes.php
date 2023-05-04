<?php

namespace Modules\Class\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Class\Database\factories\ClassesFactory;

class Classes extends Model
{
    use HasFactory;

    public const ONN = 1;
    public const OF = 0;

    protected $guarded = [];
    protected $table = 'classes';

    protected static function newFactory()
    {
        return ClassesFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return HasMany
     */
    public function classExpert(): HasMany
    {
        return $this->hasMany(ClassExpert::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function classHost(): HasMany
    {
        return $this->hasMany(ClassHost::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function classCourse(): HasMany
    {
        return $this->hasMany(ClassCourseMapping::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function classPackage(): HasMany
    {
        return $this->hasMany(ClassPackage::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function classTopicAndType(): HasMany
    {
        return $this->hasMany(ClassTopicAndType::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function classOccurranceDate(): HasMany
    {
        return $this->hasMany(ClassOccurranceDate::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function classParticipants(): HasMany
    {
        return $this->hasMany(ClassParticipants::class, 'class_id');
    }

    /**
     * @return BelongsTo
     */
    public function zoomUser(): BelongsTo
    {
        return $this->belongsTo(ZoomUsers::class, 'zoom_account');
    }
}
