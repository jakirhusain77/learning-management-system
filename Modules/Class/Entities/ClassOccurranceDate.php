<?php

namespace Modules\Class\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Modules\Class\Database\factories\ClassOccurranceDateFactory;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\Student\Entities\Student;

class ClassOccurranceDate extends Model
{
    use HasFactory;

    public const SUCCESS = 'success';
    public const PENDING = 'pending';
    public const RUNNING = 'running';
    public const FAILED = 'failed';

    protected $guarded = [];
    protected $table = 'class_occurrance_date';

    protected static function newFactory()
    {
        return ClassOccurranceDateFactory::new();
    }

    /**
     * @return BelongsTo
     */
    public function classes(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    /**
     * @return HasMany
     */
    public function class_csat_form(): HasMany
    {
        return $this->hasMany(ClassCSATForm::class, 'class_date_relation_id');
    }

    /**
     * @return HasMany
     */
    public function classParticipants(): HasMany
    {
        return $this->hasMany(ClassParticipants::class, 'timeMappingId');
    }

    /**
     * @return HasManyThrough
     */
    public function students(): HasManyThrough
    {
        return $this->hasManyThrough(
            Student::class,
            ClassParticipants::class,
            'timeMappingId', // Foreign key on classParticipants table...
            'id', // Foreign key on students table...
            'id', // Local key on classOccurranceDate table...
            'student_id' // Local key on classParticipants table...
        );
    }

    public function scopeSearchAndFilter(
        Builder $query,
        array $filters
    ): Builder {
        return $query
            ->when(
                array_key_exists('class_time', $filters) &&
                    $filters['class_time'] == 'F',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '>=',
                    date('Y-m-d H:i:s')
                )
            )
            ->when(
                array_key_exists('class_time', $filters) &&
                    $filters['class_time'] == 'P',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '<=',
                    date('Y-m-d H:i:s')
                )
            )
            ->when(
                array_key_exists('min_date', $filters) &&
                    array_key_exists('max_date', $filters),
                fn(Builder $builder) => $builder->whereBetween('class_start', [
                    date('Y-m-d', strtotime($filters['min_date'])) .
                    ' 00:00:00',
                    date('Y-m-d', strtotime($filters['max_date'])) . ' 23:59:59'
                ])
            )
            ->when(
                array_key_exists('status', $filters),
                fn(Builder $builder) => $builder->whereRelation(
                    'classes',
                    'status',
                    '=',
                    $filters['status']
                )
            )
            ->when(
                array_key_exists('course_id', $filters),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->whereHas(
                        'classCourse',
                        fn(Builder $builder) => $builder->whereIn(
                            'course_id',
                            $filters['course_id']
                        )
                    )
                )
            )
            ->when(
                array_key_exists('package_id', $filters),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->whereHas(
                        'classPackage',
                        fn(Builder $builder) => $builder->whereIn(
                            'package_id',
                            $filters['package_id']
                        )
                    )
                )
            )
            ->when(
                array_key_exists('batch_id', $filters),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $query) => $query->whereHas(
                        'classCourse',
                        function (Builder $query) use ($filters) {
                            $query->whereHas('classCourseBatch', function (
                                Builder $query
                            ) use ($filters) {
                                $query->whereIn(
                                    'batch_id',
                                    $filters['batch_id']
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                array_key_exists('search', $filters),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->whereHas('classes', function (Builder $query) use (
                        $filters
                    ) {
                        $searchTerm = $filters['search'];
                        $query
                            ->where(
                                'class_name',
                                'LIKE',
                                '%' . $searchTerm . '%'
                            )
                            ->orWhereRelation(
                                'classExpert',
                                'expert_name',
                                'LIKE',
                                '%' . $searchTerm . '%'
                            )
                            ->orWhereRelation(
                                'classHost',
                                'host_name',
                                'LIKE',
                                '%' . $searchTerm . '%'
                            )
                            ->orWhereRelation(
                                'classTopicAndType',
                                'topic',
                                'LIKE',
                                '%' . $searchTerm . '%'
                            )
                            ->orWhereHas(
                                'classCourse',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . $searchTerm . '%'
                                )
                            );
                    });
                })
            );
    }
}
