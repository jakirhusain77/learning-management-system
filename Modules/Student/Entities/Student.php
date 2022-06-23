<?php

namespace Modules\Student\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Class\Entities\ClassParticipants;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\EmailTemplate\Entities\EmailTemplate;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\Notification\Entities\NotificationUser;
use Modules\NPS\Entities\NPSForm;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\Result\Entities\Result;
use Modules\Student\Database\factories\StudentFactory;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Tags\HasTags;

class Student extends Authenticatable
{
    use HasFactory, HasApiTokens, HasTags, Notifiable;
    use LogsActivity;

    public const PENDING = 0;
    public const DISABLED = 2;
    public const ACTIVE = 1;
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'status' => 'integer',
        'email_verified_at' => 'datetime',
        'forum_token_time' => 'datetime',
        'last_login' => 'datetime'
    ];

    protected static function newFactory()
    {
        return StudentFactory::new();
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
    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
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
     * @return BelongsTo
     */
    public function notification_user(): BelongsTo
    {
        return $this->belongsTo(NotificationUser::class, 'user_id', 'id');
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
            'id');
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
        return $this->hasMany(StudentAssignmentVideoMapping::class,'student_id');
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(StudentResultVideoMapping::class, 'student_id');
    }

    // activity log

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults();
    }

    protected static $recordEvents = ['created', 'updated'];

    // customizing the log name
    protected static $logName = 'user';

    public function getDescriptionForEvent(string $eventName) : string
    {
        return "Logged In Successfully";
    }

}
