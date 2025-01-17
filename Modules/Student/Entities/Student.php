<?php

namespace Modules\Student\Entities;

use App\Models\FcmToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Entities\Tag;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Illuminate\Support\Facades\Validator;
use Modules\Class\Entities\ClassParticipants;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\Country\Entities\Country;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\MockAnswer;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Notification\Entities\NotificationUser;
use Modules\NPS\Entities\NPSForm;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStartAndPause;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudentReport;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\Student\Database\factories\StudentFactory;
use Modules\Student\Http\Traits\CheckListingFiltersValidation;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\Topic\Entities\StudentAssignmentVideoMapping;
use Spatie\Tags\HasTags;

class Student extends Authenticatable
{
    use HasFactory,
        HasApiTokens,
        HasTags,
        Notifiable,
        CheckListingFiltersValidation;

    public const PENDING = 0;
    public const DISABLED = 2;
    public const ACTIVE = 1;
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'status' => 'integer',
        'email_verified_at' => 'datetime',
        'forum_token_time' => 'datetime',
        'tmp_verification_token_expire_at' => 'datetime',
        'last_login' => 'datetime'
    ];

    /**
     * @return StudentFactory
     */
    protected static function newFactory(): StudentFactory
    {
        return StudentFactory::new();
    }

    public function performanceCoachStartAndPause(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachStartAndPause::class,
            'student_id'
        );
    }

    /**
     * @return HasMany
     */
    // public function meetings(): HasMany
    // {
    //     return $this->hasMany(BookACallMeeting::class, 'student_id');
    // }


    public function courses()
    {
        return $this->belongsToMany(Course::class, 'enrollments', 'student_id', 'course_id');
    }

    public function courseOptionalQuestionAnswers()
    {
        return $this->hasMany(MockAnswer::class);
    }



    public function scopeWithSearchAndFilters(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['student_id'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->where('id', $filters['student_id']);
                })
            )
            ->when(
                !is_null($filters['residence'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    if ($filters['residence'] == 'international') {
                        $query->whereNotIn('country', [
                            'india',
                            'India',
                            'INDIA'
                        ]);
                    } else {
                        $query->whereIn('country', ['india', 'India', 'INDIA']);
                    }
                })
            )
            ->courseBatchAndPackageFilter($filters)
            ->when(
                !is_null($filters['bootcamp_name'] ?? null),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder->whereIn(
                            'bootcamp_id',
                            $filters['bootcamp_name']
                        );
                    }
                )
            )
            ->when(
                !is_null($filters['is_batch_associated'] ?? null) &&
                    $filters['is_batch_associated'] == 'Y',
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) {
                        $builder->whereNotNull('batch_id');
                    }
                )
            )
            ->when(
                !is_null($filters['is_batch_associated'] ?? null) &&
                    $filters['is_batch_associated'] == 'N',
                fn(Builder $builder) => $builder
                    ->whereHas('enrollments')
                    ->whereNotIn(
                        'students.id',
                        Enrollment::query()
                            ->select('student_id')
                            ->distinct()
                            ->whereNotNull('batch_id')
                    )
            )
            ->when(
                !is_null($filters['enrollment_form_filled'] ?? null),
                function (Builder $builder) use ($filters) {
                    if ($filters['enrollment_form_filled'] === 'Yes') {
                        $builder->whereNotNull('enrollment_form_filled_at');
                    } else {
                        $builder->whereNull('enrollment_form_filled_at');
                    }
                }
            )
            ->when(
                !is_null($filters['enrollment_created_date_from'] ?? null) &&
                    !is_null($filters['enrollment_created_date_to'] ?? null) &&
                    $this->checkEnrollmentDate([
                        'enrollment_created_date_to' =>
                        $filters['enrollment_created_date_to'],
                        'enrollment_created_date_from' =>
                        $filters['enrollment_created_date_from']
                    ]),
                fn(Builder $builder) => $builder->whereRelation(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder->whereBetween('created_at', [
                            Carbon::make(
                                $filters['enrollment_created_date_from']
                            ),
                            Carbon::make(
                                $filters['enrollment_created_date_to']
                            )?->addDay()
                        ]);
                    }
                )
            )
            ->when(
                !is_null($filters['student_created_date_from'] ?? null) &&
                    !is_null($filters['student_created_date_to'] ?? null) &&
                    $this->checkStudentDate([
                        'student_created_date_to' =>
                        $filters['student_created_date_to'],
                        'student_created_date_from' =>
                        $filters['student_created_date_from']
                    ]),
                fn(Builder $builder) => $builder->whereBetween('created_at', [
                    Carbon::make($filters['student_created_date_from']),
                    Carbon::make($filters['student_created_date_to'])?->addDay()
                ])
            )
            ->when(
                !is_null(
                    $filters['enrollment_form_filled_date_from'] ?? null
                ) &&
                    !is_null(
                        $filters['enrollment_form_filled_date_to'] ?? null
                    ) &&
                    $this->checkEnrollmentFormFilledDate([
                        'enrollment_form_filled_date_to' =>
                        $filters['enrollment_form_filled_date_to'],
                        'enrollment_form_filled_date_from' =>
                        $filters['enrollment_form_filled_date_from']
                    ]),
                fn(Builder $builder) => $builder->whereBetween(
                    'enrollment_form_filled_at',
                    [
                        Carbon::make(
                            $filters['enrollment_form_filled_date_from']
                        ),
                        Carbon::make(
                            $filters['enrollment_form_filled_date_to']
                        )?->addDay()
                    ]
                )
            )
            ->when($this->checkQuestion(98, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(98, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 98, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 98, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(1, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(1, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 1, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 1, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(88, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(88, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 88, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 88, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(83, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(83, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 83, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 83, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(82, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(82, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 82, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 82, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(86, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(86, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 86, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 86, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(92, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(92, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 92, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 92, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(80, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(80, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 80, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 80, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(79, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(79, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 79, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 79, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(81, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(81, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 81, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 81, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(87, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(87, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 87, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 87, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(95, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(95, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 95, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 95, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(77, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(77, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 77, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 77, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(78, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(78, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 78, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 78, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(15, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(15, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 15, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 15, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(16, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(16, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 16, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 16, $question['options']);
                    }
                });
            })
            ->when($this->checkQuestion(17, $data, false) === 1, function (
                Builder $builder
            ) use ($data) {
                $builder->whereHas('enrollmentQuestionAnswers', function (
                    Builder $query
                ) use ($data) {
                    $question = $this->checkQuestion(17, $data, true);
                    if ($question['question_operator'] === 'or') {
                        $this->whereWithOr($query, 17, $question['options']);
                    } else {
                        $this->whereWithAnd($query, 17, $question['options']);
                    }
                });
            })
            ->when(
                !is_null($filters['country'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->whereIn('country', $filters['country']);
                })
            )
            ->when(
                !is_null($filters['state'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filters
                ) {
                    $query->whereIn('state', $filters['state']);
                })
            )
            ->when(
                !is_null($filters['is_active'] ?? null) &&
                    $filters['is_active'] == 1,
                fn(Builder $builder) => $builder->where('status', 1)
            )
            ->when(
                !is_null($filters['enrollment_status'] ?? null) &&
                    $filters['enrollment_status'] == 1,
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) {
                        $query->where('status', Enrollment::ACTIVE);
                    }
                )
            )
            ->searchForListing($filters);
    }

    /**
     * @param Builder $query
     * @param $questionId
     * @param $options
     * @return void
     */
    private function whereWithOr(Builder $query, $questionId, $options): void
    {
        $query
            ->where('question_id', $questionId)
            ->where(function ($query) use ($options) {
                $query->whereJsonContains('answer', $options[0]);
                foreach ($options as $index => $item) {
                    if ($index === 0) continue;
                    $query->orWhereJsonContains('answer', $item);
                }
            });
    }

    /**
     * @param Builder $query
     * @param $questionId
     * @param $options
     * @return void
     */
    private function whereWithAnd(Builder $query, $questionId, $options): void
    {
        $query->where('question_id', '=', $questionId);
        foreach ($options as $item) {
            $query->whereJsonContains('answer', $item);
        }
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

    public static function getTagClassName(): string
    {
        return Tag::class;
    }

    /**
     * @return Collection
     */
    public function bootcamp_names(): Collection
    {
        return $this->enrollments()
            ->whereNotNull('bootcamp_id')
            ->select(['student_id', 'bootcamp_id', 'bootcamp_name'])
            ->get()
            ->unique('bootcamp_id')
            ->pluck('bootcamp_name');
    }

    /**
     * @return HasMany
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function bookDeliveryLogs(): HasMany
    {
        return $this->hasMany(BookDeliveryLog::class, 'student_id');
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // write a hasManyThrough relationship from students to resultExercisesScores through results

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
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function resultExercisesScores(): HasManyThrough
    {
        return $this->hasManyThrough(
            ResultExerciseScore::class,
            Result::class,
            'student_id', // Foreign key on the result table...
            'result_id', // Foreign key on the result_exercises_scores table...
            'id', // Local key on the students table...
            'id' // Local key on the result table...
        );
    }

    /**
     * @return HasMany
     */
    public function npsform(): HasMany
    {
        return $this->hasMany(NPSForm::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function enrollmentQuestionAnswers(): HasMany
    {
        return $this->hasMany(EnrollmentQuestionAnswer::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function classcsat(): HasMany
    {
        return $this->hasMany(ClassCSATForm::class);
    }

    /**
     * @return HasOne
     */
    public function performanceCoach(): HasOne
    {
        return $this->hasOne(
            PerformanceCoachStudents::class,
            'student_id'
        )->orderBy('id', 'DESC');
    }

    public function performanceCoaches(): HasMany
    {
        return $this->hasMany(PerformanceCoachStudents::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function performanceCoachCalls(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachCallSchedule::class,
            'student_id'
        );
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATForm(): HasMany
    {
        return $this->hasMany(AssignmentCSATForm::class, 'student_id');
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
    public function classParticipants(): HasMany
    {
        return $this->hasMany(ClassParticipants::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentLogMapping(): HasMany
    {
        return $this->hasMany(AssignmentLogMapping::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function notification_user(): HasMany
    {
        return $this->hasMany(NotificationUser::class, 'user_id');
    }

    /**
     * @return MorphOne
     */
    public function emailTemplate(): MorphOne
    {
        return $this->morphOne(EmailTemplate::class, 'model');
    }

    /**
     * @return HasManyThrough
     */
    public function assignments(): HasManyThrough
    {
        return $this->hasManyThrough(
            StudentAssignment::class,
            Enrollment::class,
            'student_id',
            'enrollment_id',
            'id',
            'id'
        );
    }

    /**
     * @return HasMany
     */
    public function taskFiles(): HasMany
    {
        return $this->hasMany(ProjectTaskStudentFiles::class, 'student_id');
    }

    /**
     * @return HasMany
     */
    public function studentAssignmentVideoMapping(): HasMany
    {
        return $this->hasMany(
            StudentAssignmentVideoMapping::class,
            'student_id'
        );
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(StudentResultVideoMapping::class, 'student_id');
    }

    public function performanceCoachReport(): HasOne
    {
        return $this->hasOne(
            PerformanceCoachStudentReport::class,
            'student_id'
        );
    }

    public function weekdayAvailability(): HasMany
    {
        return $this->hasMany(StudentWeekDayAvailability::class, 'student_id');
    }

    public function scopeIsActive(Builder $query): Builder
    {
        return $query->where('status', Student::ACTIVE);
    }

    public function scopeCourseBatchAndPackageFilter(
        Builder $query,
        array $filters
    ): Builder {
        return $query
            ->when(
                !is_null($filters['course_id'] ?? null) &&
                    is_null($filters['batch_id'] ?? null) &&
                    $this->checkCourseIds($filters['course_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder
                            ->whereNull('package_id')
                            ->whereIn('course_id', $filters['course_id']);
                    }
                )
            )

            ->when(
                !is_null($filters['city'] ?? null),
                fn(Builder $builder) => $builder->whereIn('city', $filters['city'])
            )
            ->when(
                !is_null($filters['package_id'] ?? null) &&
                    $this->checkPackageIds($filters['package_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) use ($filters) {
                        $query->whereIn('package_id', $filters['package_id']);
                    }
                )
            )
            ->when(
                !is_null($filters['course_id'] ?? null) &&
                    !is_null($filters['batch_id'] ?? null) &&
                    $this->checkCourseIds($filters['course_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder
                            // ->whereNull('package_id') //  Commented on 7th Jul 2023
                            ->whereIn('course_id', $filters['course_id'])
                            ->whereIn('batch_id', $filters['batch_id']);
                    }
                )
            )
            ->when(
                !is_null($filters['batch_id'] ?? null) &&
                    is_null($filters['course_id'] ?? null),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder
                            //->whereNull('package_id') //  Commented on 7th Jul 2023
                            ->whereIn('batch_id', $filters['batch_id']);
                    }
                )
            )
            ->when(
                !is_null($filters['course_id'] ?? null) &&
                    !is_null($filters['batch_id'] ?? null) &&
                    !is_null($filters['enrollment_status'] ?? null) &&
                    $this->checkCourseIds($filters['course_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder
                            // ->whereNull('package_id') //  Commented on 7th Jul 2023
                            ->whereIn('course_id', $filters['course_id'])
                            ->whereIn('batch_id', $filters['batch_id'])
                            ->where('status', $filters['enrollment_status']);
                    }
                )
            );
    }

    public function scopeCourseBatchAndPackageFilterForNotifications(
        Builder $query,
        array $filters
    ): Builder {
        return $query
            ->when(
                !is_null($filters['course_id'] ?? null) &&
                    is_null($filters['batch_id'] ?? null) &&
                    $this->checkCourseIds($filters['course_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder->where(
                            fn(Builder $query) => $query
                                ->where('status', Enrollment::ACTIVE)
                                // ->whereNull('package_id')
                                ->whereIn('course_id', $filters['course_id'])
                        );
                    }
                )
            )
            ->when(
                !is_null($filters['package_id'] ?? null) &&
                    $this->checkPackageIds($filters['package_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function ($query) use ($filters) {
                        $query
                            ->where('status', Enrollment::ACTIVE)
                            ->whereIn('package_id', $filters['package_id']);
                    }
                )
            )
            ->when(
                !is_null($filters['course_id'] ?? null) &&
                    !is_null($filters['batch_id'] ?? null) &&
                    $this->checkCourseIds($filters['course_id']),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder->where(
                            fn(Builder $query) => $query
                                ->where('status', Enrollment::ACTIVE)
                                // ->whereNull('package_id')
                                ->whereIn('course_id', $filters['course_id'])
                                ->whereIn('batch_id', $filters['batch_id'])
                        );
                    }
                )
            )
            ->when(
                !is_null($filters['batch_id'] ?? null) &&
                    is_null($filters['course_id'] ?? null),
                fn(Builder $builder) => $builder->whereHas(
                    'enrollments',
                    function (Builder $builder) use ($filters) {
                        $builder->where(
                            fn(Builder $query) => $query
                                ->where('status', Enrollment::ACTIVE)
                                // ->whereNull('package_id')
                                ->whereIn('batch_id', $filters['batch_id'])
                        );
                    }
                )
            );
    }

    public function scopeSearchForListing(
        Builder $query,
        array $filters
    ): Builder {
        return $query->when(
            !is_null($filters['search'] ?? null),
            fn(Builder $builder) => $builder->where(function ($query) use (
                $filters
            ) {
                $query
                    ->where('reg_code', 'LIKE', '%' . $filters['search'] . '%')
                    ->orWhere(
                        'full_name',
                        'LIKE',
                        '%' . $filters['search'] . '%'
                    )
                    ->orWhere('email', 'LIKE', '%' . $filters['search'] . '%')
                    ->orWhere('phone', 'LIKE', '%' . $filters['search'] . '%');
            })
        );
    }

    public function scopeSearchForReferral(
        Builder $query,
        array $filters
    ): Builder {
        return $query->when(
            !is_null($filters['search'] ?? null),
            fn(Builder $builder) => $builder->where(function ($query) use (
                $filters
            ) {
                $query
                    ->Where(
                        'full_name',
                        'LIKE',
                        '%' . $filters['search'] . '%'
                    )
                    ->orWhere('email', 'LIKE', '%' . $filters['search'] . '%')
                    ->orWhere('phone', 'LIKE', '%' . $filters['search'] . '%');
            })
        );
    }

    public function scopeSearchAndFilterForReferral(Builder $query, array $filterData): Builder
    {
        return
            $query
            ->when(
                !is_null($filterData['name'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use (
                    $filterData
                ) {
                    $query->where('full_name', $filterData['name']);
                })
            )
            ->when(
                array_key_exists('addedStartDate', $filterData) &&
                    array_key_exists('addedEndDate', $filterData) &&
                    $this->checkDateFormat($filterData),
                function (Builder $builder) use ($filterData) {
                    $startDate = Carbon::make($filterData['addedStartDate'])->startOfDay();
                    $endDate = Carbon::make($filterData['addedEndDate'])->endOfDay();

                    return $builder->whereNotNull('created_at')
                        ->whereBetween('created_at', [$startDate, $endDate]);
                }
            )

            ->searchForReferral($filterData);
    }

    private function checkDateFormat($data): array
    {
        return Validator::make($data, [
            'addedStartDate' => ['required', 'date_format:Y-m-d'],
            'addedEndDate' => ['required', 'date_format:Y-m-d'],
        ])->validate();
    }


    /**
     * @return BelongsTo
     */
    public function countryRelation(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    /**
     * @return HasMany
     */
    public function studentStepMappings(): HasMany
    {
        return $this->hasMany(StudentDashboardJourneyStepsMapping::class, 'student_id');
    }


    /**
    * @return MorphMany
    */
    public function fcmTokens(): MorphMany
    {
        return $this->morphMany(FcmToken::class, 'tokenable');
    }
}
