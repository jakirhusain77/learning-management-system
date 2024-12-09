<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\NewAccessToken;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Country\Entities\Country;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Notification\Entities\NotificationComment;
use Modules\Package\Entities\Package;
use Modules\PerformanceCoach\Entities\PerformanceCoachBlockSlot;
use Modules\PerformanceCoach\Entities\PerformanceCoachCallSchedule;
use Modules\PerformanceCoach\Entities\PerformanceCoachStudents;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\Student\Entities\Student;
use Modules\Topic\Entities\Topic;
use Modules\User\Entities\UserJobRoleMapping;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Modules\Course\Entities\CourseInstructorMapping;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;
use Modules\StudentBookACall\Entities\BookACallUserEvent;


class User extends Authenticatable
{
    use HasApiTokens,
        HasFactory,
        Notifiable,
        HasRoles,
        SoftDeletes,
        LogsActivity;

    public const USER_BLOCKED = 2;
    public const USER_PENDING = 3;
    public const USER_APPROVED = 1;
    public const USER_DISABLED = 0;
    public const USER_PERFORMANCE_COACH_OVER_BURDENED = 'Y';
    public const USER_PERFORMANCE_COACH_NOT_OVER_BURDENED = 'N';
    public const USER_PERFORMANCE_COACH_NOT_CHECKED = 'NA';
    public const USER_CSV_EXPORT_NOTIFICATION = 1;
    protected static $logName = 'user';

    public const HAS_EVENT = 1;

    public const NO_EVENT = 0;


    protected string $guard_name = 'sanctum';
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = ['password', 'remember_token'];
    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => 'integer',
        'email_verified_at' => 'datetime'
    ];

    /**
     * Create a new personal access token for the user.
     *
     * @param string $name
     * @param bool|null $rememberMe
     * @param array $abilities
     * @return NewAccessToken
     */
    public function createToken(
        string $name,
        array $abilities = ['*'],
        bool|null $rememberMe = false
    ): NewAccessToken {
        $token = $this->tokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plainTextToken = Str::random(40)),
            'abilities' => $abilities,
            'expires_at' =>
            $rememberMe == true
                ? null
                : now()->addHours(env('TOKEN_EXPIRY_HOURS', 6))
        ]);

        return new NewAccessToken(
            $token,
            $token->getKey() . '|' . $plainTextToken
        );
    }

    /**
     * @return HasMany
     */
    public function courseBatches(): HasMany
    {
        return $this->hasMany(CourseBatch::class);
    }

    /**
     * @return BelongsTo
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(__CLASS__, 'created_by');
    }

    /**
     * @return BelongsTo
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(__CLASS__, 'updated_by');
    }

    /**
     * @return HasMany
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function courseCategories(): HasMany
    {
        return $this->hasMany(CourseCategory::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class, 'created_by');
    }

    /**
     * @return BelongsToMany
     */
    public function pcAllocatedStudents(): BelongsToMany
    {
        return $this->belongsToMany(
            Student::class,
            'performance_coach_students',
            'performance_coach_id',
            'student_id'
        )->wherePivot('status', 1);
    }

    /**
     * @return HasMany
     */
    public function pcAllocatedCalls(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachCallSchedule::class,
            'performance_coach_id'
        );
    }

    /**
     * @return HasMany
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(CourseFaq::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Course::class, 'created_by');
    }

    /**
     * @return HasMany
     */
    public function job_roles(): HasMany
    {
        return $this->hasMany(UserJobRoleMapping::class, 'user_id');
    }

    /**
     * @return BelongsTo
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    /**
     * @return HasMany
     */
    public function evaluatorcsatclass(): HasMany
    {
        return $this->hasMany(EvaluatorCSATForm::class);
    }

    /**
     * @return HasMany
     */
    public function evaluator_results(): HasMany
    {
        return $this->hasMany(Result::class, 'evaluator_id');
    }

    /**
     * @return MorphOne
     */
    public function emailTemplate(): MorphOne
    {
        return $this->morphOne(EmailTemplate::class, 'model');
    }

    /**
     * @return HasMany
     */
    public function enrollment_csv_report(): HasMany
    {
        return $this->hasMany(EnrollmentCSVReport::class);
    }

    /**
     * @return HasMany
     */
    public function comments(): HasMany
    {
        return $this->hasMany(NotificationComment::class);
    }

    // activity log

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(StudentResultVideoMapping::class, 'evaluator_id');
    }

    /**
     * @return HasMany
     */
    public function events(): HasMany
    {
        return $this->hasMany(BookACallUserEvent::class, 'user_id');
    }


    /**
     * @return HasMany
     */
    // public function meetings(): HasMany
    // {
    //     return $this->hasMany(BookACallMeeting::class, 'instructor_id');
    // }
    // customizing the log name

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults();
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        $dirtyAttributes = $this->getDirty();
        $updatedColumns = [];

        $columnsToSkip = ['updated_at']; // Replace with the columns you want to skip

        if ($eventName === 'updated') {
            $originalAttributes = $this->getOriginal();

            foreach ($dirtyAttributes as $column => $value) {
                if (
                    $this->getOriginal($column) !== $value &&
                    !in_array($column, $columnsToSkip)
                ) {
                    $updatedColumns[] = $column;
                }
            }
        }

        $columnValues = [];

        foreach ($updatedColumns as $column) {
            $oldValue = $originalAttributes[$column];
            $columnValues[] = $column . ':' . $oldValue;
        }

        $message = 'Record ' . $eventName;

        if ($eventName === 'updated' && !empty($columnValues)) {
            $message .= ': Previous ' . implode(', ', $columnValues);
        }

        return $message;
    }


    /**
     * @return HasMany
     */
    public function studentCoach(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachStudents::class,
            'performance_coach_id'
        )->where('status', 1);
    }

    /**
     * Send a password reset notification to the user.
     *
     * @param string $token
     * @return void
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * @return HasMany
     */
    public function blocked_slots(): HasMany
    {
        return $this->hasMany(
            PerformanceCoachBlockSlot::class,
            'performance_coach_id',
            'id'
        );
    }

    public function emails(): HasMany
    {
        return $this->hasMany(UserEmail::class, 'user_id');
    }

    /**
     * @return HasMany
     */
    public function instructor_results(): HasMany
    {
        return $this->hasMany(CourseInstructorMapping::class, 'instructor_id');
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
                    $query->where('full_name', 'like', '%' . $filters['search'] . '%')
                        ->orWhere('email', 'like', '%' . $filters['search'] . '%');
                })
            )
            ->when(
                !is_null($filters['status'] ?? null),
                fn(Builder $builder) => $builder->where('status', $filters['status'])
            )
            ->when(
                isset($filters['system_role']),
                function ($query) use ($filters) {
                    $query->whereHas('roles', function ($query) use ($filters) {
                        $query->whereIn('id', $filters['system_role']);
                    });
                }
            );
    }

    /**
    * @return MorphMany
    */
    public function fcmTokens(): MorphMany
    {
        return $this->morphMany(FcmToken::class, 'tokenable');
    }
}
