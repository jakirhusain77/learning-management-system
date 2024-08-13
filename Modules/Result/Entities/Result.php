<?php

namespace Modules\Result\Entities;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Assignment\Entities\Assignment;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Result\Database\factories\ResultFactory;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Result extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, SoftDeletes;

    public const ACTIVE = 1;
    public const PENDING = 2;
    public const DEACTIVE = 0;
    public const RESUBMIT = 3;
    public const EVALUATED = 5;
    public const EMAIL_SENT = 1;
    public const EMAIL_NOT_SENT = 0;

    public const REVIEW_DONE = 1;
    public const REVIEW_NOT_DONE = 0;

    public const REASON_ONE = 'Resubmission due to high plagiarism';
    public const REASON_TWO = 'Resubmission due to incorrect submission by student';
    public const REASON_THREE = 'Resubmission due to incomplete assignment';
    public const REASON_FOUR = 'Resubmission due to low marks resubmission after evaluator feedback';

    protected $guarded = [];

    protected static function newFactory()
    {
        return ResultFactory::new();
    }

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'integer',
        'evaluation_due_date' => 'datetime',
        'evaluation_date' => 'datetime',
        'email_verified_at' => 'datetime'
    ];

    public function scopeSearchAndFilter(
        Builder $query,
        User $authUser,
        array $filters
    ): Builder {
        $isEvaluator = $authUser->getRoleNames()->first() ?? null;
        return $query
            ->where('latest', Result::ACTIVE)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->where('status', '!=', Result::RESUBMIT);
                    $query->where('status', '!=', Result::DEACTIVE);
                });
            })
            ->when(
                !is_null($isEvaluator) && $isEvaluator == 'Evaluator',
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    $authUser->id
                )
            )
            ->when(
                !is_null($filters['evaluator'] ?? null),
                fn(Builder $builder) => $builder->where(
                    'evaluator_id',
                    $filters['evaluator']
                )
            )
            ->when(
                !is_null($filters['evaluation_status'] ?? null) &&
                    self::checkEvaluationStatus($filters['evaluation_status']),
                function (Builder $builder) use ($filters) {
                    if (
                        $filters['evaluation_status'] === 'Evaluation OverDue'
                    ) {
                        $builder
                            ->where(function ($query) {
                                $query
                                    ->where('status', '=', Result::ACTIVE)
                                    ->orWhere('status', '=', Result::RESUBMIT);
                            })
                            ->whereDate(
                                'evaluation_due_date',
                                '<',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        $filters['evaluation_status'] === 'Evaluation Due'
                    ) {
                        $builder
                            ->where(function ($query) {
                                $query
                                    ->where('status', '=', Result::ACTIVE)
                                    ->orWhere('status', '=', Result::RESUBMIT);
                            })
                            ->where(
                                'evaluation_due_date',
                                '>',
                                now()->format('Y-m-d')
                            );
                    } elseif (
                        $filters['evaluation_status'] === 'Evaluation Completed'
                    ) {
                        $builder->where('status', '=', Result::EVALUATED);
                    }
                }
            )
            ->when(
                !is_null($filters['student'] ?? null),
                fn(Builder $builder) => $builder->where(
                    'student_id',
                    '=',
                    $filters['student']
                )
            )
            ->when(
                !is_null($filters['course_id'] ?? null),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function ($query) use ($filters) {
                            $query->whereHas('enrollment', function (
                                $query
                            ) use ($filters) {
                                $query->whereRelation(
                                    'course',
                                    'id',
                                    '=',
                                    $filters['course_id']
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                !is_null($filters['assignment_type'] ?? null) &&
                    self::checkAssignmentType($filters['assignment_type']),
                fn(Builder $builder) => $builder->where(
                    fn(Builder $query) => $query->whereHas(
                        'student_assignment',
                        function (Builder $query) use ($filters) {
                            $query->whereRelation(
                                'assignment',
                                'assignment_type',
                                '=',
                                $filters['assignment_type']
                            );
                        }
                    )
                )
            )
            ->when(
                !is_null($filters['batch_ids'] ?? null) &&
                    self::checkBatchIds($filters['batch_ids']),
                fn(Builder $builder) => $builder->whereRelation(
                    'student_assignment.enrollment.batch',
                    fn(Builder $query) => $query->whereIn(
                        'id',
                        $filters['batch_ids']
                    )
                )
            )
            ->when(
                !is_null($filters['submitted_date_from'] ?? null) &&
                    self::checkSubmittedDatesForIndex([
                        'submitted_date_from' => $filters['submitted_date_from'],
                        // 'submitted_date_to' => $filters['submitted_date_to']
                    ]),
                function (Builder $builder) use ($filters) {
                    $submittedDateFrom = Carbon::make(
                        $filters['submitted_date_from']
                    )?->format('Y-m-d 00:00:01');
                    if (!is_null($filters['submitted_date_to'] ?? null)) {
                        $submittedDateTo = Carbon::make(
                            $filters['submitted_date_to']
                        )?->format('Y-m-d 23:59:59');
                        return $builder->whereBetween('submitted_date', [
                            $submittedDateFrom,
                            $submittedDateTo
                        ]);
                    }

                    return $builder->where(
                        'submitted_date',
                        '>=',
                        $submittedDateFrom
                    );
                }
            )
            ->when(
                !is_null($filters['submitted_date_to'] ?? null) &&
                    !$filters['submitted_date_from'],
                fn(Builder $builder) => $builder->where(
                    'submitted_date',
                    '<=',
                    Carbon::make($filters['submitted_date_to'])?->format(
                        'Y-m-d 23:59:59'
                    )
                )
            )
            ->when(
                !is_null($filters['evaluation_date_from'] ?? null) &&
                    self::checkEvaluationDate([
                        'evaluation_date_from' =>
                            $filters['evaluation_date_from']
                    ]),
                function (Builder $builder) use ($filters) {
                    $EvaluationDateFrom = Carbon::make(
                        $filters['evaluation_date_from']
                    )?->format('Y-m-d 00:00:01');
                    if (!is_null($filters['evaluation_date_to'] ?? null)) {
                        $evaluationDateTo = Carbon::make(
                            $filters['evaluation_date_to']
                        )?->format('Y-m-d 23:59:59');
                        return $builder->whereBetween('evaluation_date', [
                            $EvaluationDateFrom,
                            $evaluationDateTo
                        ]);
                    }

                    return $builder->where(
                        'evaluation_date',
                        '>=',
                        $EvaluationDateFrom
                    );
                }
            )
            ->when(
                !is_null($filters['evaluation_date_to'] ?? null) &&
                    !$filters['evaluation_date_from'],
                fn(Builder $builder) => $builder->where(
                    'evaluation_date',
                    '<=',
                    Carbon::make($filters['evaluation_date_to'])?->format(
                        'Y-m-d 23:59:59'
                    )
                )
            )
            ->when(
                !is_null($filters['search'] ?? null) &&
                    $filters['search'] !== '',
                fn(Builder $builder) => $builder->where(function (
                    Builder $query
                ) use ($filters) {
                    $searchTerm = $filters['search'];
                    $query
                        ->where('assignment_id', $searchTerm)
                        ->orWhereHas('student', function ($query) use (
                            $searchTerm
                        ) {
                            $query
                                ->where('id', 'LIKE', '%' . $searchTerm . '%')
                                ->orWhere(
                                    'email',
                                    'LIKE',
                                    '%' . $searchTerm . '%'
                                )
                                ->orWhere(
                                    'full_name',
                                    'LIKE',
                                    '%' . $searchTerm . '%'
                                );
                        })
                        ->orWhereHas(
                            'student_assignment',
                            fn(Builder $builder) => $builder
                                ->whereHas(
                                    'assignment',
                                    fn(Builder $builder) => $builder
                                        ->whereHas('topic', function (
                                            Builder $builder
                                        ) use ($searchTerm) {
                                            $builder
                                                ->where(
                                                    'id',
                                                    'LIKE',
                                                    '%' . $searchTerm . '%'
                                                )
                                                ->orWhere(
                                                    'title',
                                                    'LIKE',
                                                    '%' . $searchTerm . '%'
                                                );
                                        })
                                        ->orWhere(
                                            'assignment_code',
                                            'LIKE',
                                            '%' . $searchTerm . '%'
                                        )
                                )
                                ->orWhereHas(
                                    'enrollment',
                                    fn(Builder $builder) => $builder->where(
                                        'enrollment_code',
                                        'LIKE',
                                        '%' . $searchTerm . '%'
                                    )
                                )
                        );
                })
            );
    }

    /**
     * @return BelongsTo
     */
    public function student_assignment(): BelongsTo
    {
        return $this->belongsTo(StudentAssignment::class, 'assignment_id');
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
    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany
     */
    public function resultExerciseScores(): HasMany
    {
        return $this->hasMany(ResultExerciseScore::class, 'result_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'result_id'
        );
    }

    /**
     * @return HasMany
     */
    public function evaluatorcsatform(): HasMany
    {
        return $this->hasMany(EvaluatorCSATForm::class);
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(StudentResultVideoMapping::class, 'result_id');
    }

    /**
     * @retunr BelongsTo
     */

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function checkEvaluationStatus($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    Rule::in([
                        'All',
                        'Evaluation Due',
                        'Evaluation OverDue',
                        'Evaluation Completed'
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private static function checkAssignmentType($data): bool
    {
        Validator::make(
            ['type' => $data],
            [
                'type' => [
                    'integer',
                    Rule::in([
                        Assignment::TYPE_SUBJECTIVE,
                        Assignment::TYPE_WRITTEN
                    ])
                ]
            ]
        )->validate();

        return true;
    }

    private static function checkBatchIds($data): bool
    {
        Validator::make(
            ['ids' => $data],
            ['ids' => ['array'], 'ids.*' => ['exists:course_batches,id']],
            [
                'ids.array' => 'Batch ids should be an array',
                'ids.*.exists' => 'Id should exist in the course batches'
            ]
        )->validate();

        return true;
    }

    private static function checkEvaluationDate($data): bool
    {
        Validator::make($data, [
            'evaluation_date_from' => ['required', 'date_format:Y-m-d'],
            'evaluation_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:evaluation_date_from'
            ]
        ])->validate();
        return true;
    }

    private function checkSubmittedDatesForIndex($data): bool
    {
        Validator::make($data, [
            'submitted_date_from' => ['required',
            function ($attribute, $value, $fail) {
                $formats = ['Y-m-d', 'd-m-Y'];
                $valid = false;
        
                foreach ($formats as $format) {
                    $parsed = \DateTime::createFromFormat($format, $value);
                    if ($parsed && $parsed->format($format) === $value) {
                        $valid = true;
                        break;
                    }
                }
        
                if (!$valid) {
                    $fail($attribute.' is not a valid date.');
                }
            }],
            'submitted_date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after:submitted_date_from'
            ]
        ])->validate();
        return true;
    }
}
