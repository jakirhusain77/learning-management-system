<?php

namespace Modules\Assignment\Entities;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Modules\Assignment\Database\factories\AssignmentFactory;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Modules\Topic\Entities\Topic;
use Spatie\Tags\HasTags;

class Assignment extends Model
{
    use HasFactory, HasTags;

    public const TYPE_SUBJECTIVE = 0;
    public const TYPE_WRITTEN = 1;
    public const PLAGIARISM_NO = 0;
    public const PLAGIARISM_YES = 1;
    public const STATUS_ACTIVE = 1;
    public const STATUS_DEACTIVE = 0;

    public static function getTagClassName(): string
    {
        return Tag::class;
    }

    protected static function newFactory()
    {
        return AssignmentFactory::new();
    }

    /**
     * @return MorphToMany
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(
            self::getTagClassName(),
            'taggable',
            'taggables',
            null,
            'tag_id'
        )->orderBy('order_column');
    }

    /**
     * @return HasMany
     */
    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'assignment_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATForm(): HasMany
    {
        return $this->hasMany(AssignmentCSATForm::class, 'assignment_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentLogMapping(): HasMany
    {
        return $this->hasMany(AssignmentLogMapping::class, 'assignment_id');
    }

    /**
     * @return BelongsTo
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo
     */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /**
     * @return BelongsTo
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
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
    public function studentAssignmentVideoMapping(): HasMany
    {
        return $this->hasMany(
            StudentAssignmentVideoMapping::class,
            'assignment_id'
        );
    }

    public function scopeWithSearchAndFilters(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn (Builder $builder) => $builder->where(function ($query) use ($filters) {
                    $query->where('assignment_code', 'like', '%' . $filters['search'] . '%')
                        ->orWhereRelation(
                            'topic',
                            'title',
                            'like',
                            '%' . $filters['search'] . '%'
                        );
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn (Builder $builder) => $builder->where('status', $filters['status'])
            );
    }
    
}
