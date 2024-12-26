<?php

namespace Modules\Course\Entities;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookMaster\Entities\CourseBook;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Course\Database\factories\CourseFactory;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\Enrollment\Entities\Enrollment;
use Modules\NPS\Entities\NPSForm;
use Modules\ProjectManagement\Entities\Project;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Illuminate\Support\Facades\Cache;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStep;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    public const SIMPLE_COURSE = 1;
    public const BOOTCAMP_COURSE = 2;
    public const STATUS_ACTIVE = 1;
    public const STATUS_PENDING = 0;
    protected $guarded = [];

    protected static function newFactory()
    {
        return CourseFactory::new();
    }


    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            Cache::forget('all_courses');

            // Re-cache the data
            Cache::rememberForever('all_courses', function () {
                return self::where('status', Course::STATUS_ACTIVE)->get();
            });
        });

        static::deleted(function () {
            Cache::forget('all_courses');

            // Re-cache the data
            Cache::rememberForever('all_courses', function () {
                return self::where('status', Course::STATUS_ACTIVE)->get();
            });
        });
    }


    /**
     * @return HasMany
     */
    public function evaluators(): HasMany
    {
        return $this->hasMany(CourseEvaluatorMapping::class);
    }

    public function instructors(): HasMany
    {
        return $this->hasMany(CourseInstructorMapping::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'enrollments', 'course_id', 'student_id');
    }

    public function courseEvaluators(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'course_evaluator_mappings',
            'course_id',
            'evaluator_id'
        );
    }

    /**
     * @return HasMany
     */
    public function bookDeliveryLogs(): HasMany
    {
        return $this->hasMany(BookDeliveryLog::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function courseBooksMapping(): HasMany
    {
        return $this->hasMany(CourseBook::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function mentors(): HasMany
    {
        return $this->hasMany(CourseMentorMapping::class);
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
     * @return BelongsTo
     */
    public function defaultEvaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_evaluator_id');
    }

    /**
     * @return BelongsTo
     */
    public function defaultInstructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * @return BelongsTo
     */
    public function defaultWritingEvaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_written_evaluator_id');
    }

    /**
     * @return BelongsTo
     */
    public function studentCoach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_coach_id');
    }

    /**
     * @return BelongsToMany
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'course_books');
    }

    /**
     * @return BelongsTo
     */
    public function studentWritingCoach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_writing_coach_id');
    }

    // public function meetings()
    // {
    //     return $this->hasMany(BookACallMeeting::class, 'course_id');
    // }

    /**
     * @return BelongsTo
     */
    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelance_id');
    }

    /**
     * @return BelongsTo
     */
    public function placement(): BelongsTo
    {
        return $this->belongsTo(User::class, 'placement_id');
    }

    /**
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    /**
     * @return HasOne
     */
    public function criteria(): HasOne
    {
        return $this->hasOne(CourseCriteria::class);
    }

    /**
     * @return HasMany
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(CourseFaq::class);
    }

    /**
     * @return HasMany
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function npsform(): HasMany
    {
        return $this->hasMany(NPSForm::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATForm(): HasMany
    {
        return $this->hasMany(AssignmentCSATForm::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function classCourseMapping(): HasMany
    {
        return $this->hasMany(ClassCourseMapping::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'course_id'
        );
    }

    /**
     * @return HasManyThrough
     */
    public function student_assignments(): HasManyThrough
    {
        return $this->hasManyThrough(
            StudentAssignment::class,
            Enrollment::class,
            'course_id',
            'enrollment_id',
            'id',
            'id'
        );
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(StudentResultVideoMapping::class, 'course_id');
    }

    /**
     * @return HasMany
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @param MorphMany
     */
    public function steps(): MorphMany
    {
        return $this->morphMany('StudentDashboardJourneyStep::class', 'stepable');
    }
    /**
     * @param MorphMany
     */
    public function mappings()
    {
        return $this->morphMany('StudentDashboardJourneyStepsMapping::class', 'subject');
    }

    /**
     * @return HasMany
     */
    public function mockQuestions()
    {
        return $this->hasMany(MockQuestion::class);
    }

     /**
     * @return HasMany
     */
    public function edmingleCourse(): HasMany
    {
        return $this->hasMany(
            EdmingleBatch::class,
            'course_id'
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
                fn(Builder $builder) => $builder->where(function ($query) use ($filters) {
                    $query->where('id', 'like', '%' . $filters['search'] . '%')
                        ->orWhere('course_name', 'like', '%' . $filters['search'] . '%')
                        ->orWhereRelation(
                            'category',
                            'category_name',
                            'like',
                            '%' . $filters['search'] . '%'
                        );
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn(Builder $builder) => $builder->where('status', $filters['status'])
            )
            ->when(array_key_exists('course_category', $filters), function (
                Builder $query
            ) use ($filters) {
                $search = $filters["course_category"];
                return $query->whereRelation(
                    'category',
                    fn(Builder $query) => $query->whereIn(
                        'course_category_id',
                        (array) $search
                    )
                );
            });
    }

    public function scopeWithSearchAndFiltersAssignments(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use ($filters) {
                    $query->where('course_name', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn(Builder $builder) => $builder->where('status', $filters['status'])
            );
    }

    public function scopeWithSearchAndFiltersBootcamp(
        Builder $query,
        array $filters,
        Collection $data
    ): Builder {
        return $query
            ->when(
                !is_null($filters['search'] ?? null),
                fn(Builder $builder) => $builder->where(function ($query) use ($filters) {
                    $query->where('course_name', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn(Builder $builder) => $builder->where('status', $filters['status'])
            );
    }
}
