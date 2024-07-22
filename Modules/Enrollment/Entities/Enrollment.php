<?php

namespace Modules\Enrollment\Entities;

use App\Models\DeactivatingComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Cache;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\AssignmentSendingLog\Entities\AssignmentLogMapping;
use Modules\AssignmentTag\Entities\Tag;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;
use Modules\BookMaster\Entities\Book;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Bootcamp\Entities\BootcampBook;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\MockAnswer;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Database\factories\EnrollmentFactory;
use Modules\NPS\Entities\NPSForm;
use Modules\Package\Entities\Package;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\FirstAssignmentSendLog;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Spatie\Tags\HasTags;
use Modules\CourseBatch\Entities\EdmingleBatch;


class Enrollment extends Model
{
    use HasFactory, HasTags;

    public const PENDING = 0;
    public const ACTIVE = 1;
    public const CERTIFIED = 1;
    public const NOT_CERTIFIED = 0;
    public const MCQ_COMPLETED = 1;
    public const MCQ_NOT_COMPLETED = 0;
    public const COMPLETED = 1;
    public const NOT_COMPLETED = 0;

    public const NORMAL_ENROLLMENT = 1;
    public const PACKAGE_ENROLLMENT = 2;
    public const BOOTCAMP_ENROLLMENT = 3;
    public const PACKAGE_BATCH_ENROLLMENT = 4;
    public const ELIGIBLE = 'Eligible';
    public const NOT_ELIGIBLE = 'Not Eligible';

    public const BATCH_MIGRATED = 1;
    public const BATCH_NOT_MIGRATED = 0;

    protected static function newFactory()
    {
        return EnrollmentFactory::new();
    }


    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            Cache::forget('all_bootcamps');

            // Re-cache the data
            Cache::rememberForever('all_bootcamps', function () {
                return self::query()
                ->select('id', 'batch_date') 
                ->where('bootcamp_id', '!=', null)
                ->where('bootcamp_name', '!=', null)
                ->where('bootcamp_id', '!=', 0)
                ->groupBy('bootcamp_id')
                ->get(['id', 'bootcamp_id', 'bootcamp_name']);
            });
        });

        static::deleted(function () {
            Cache::forget('all_bootcamps');

            // Re-cache the data
            Cache::rememberForever('all_bootcamps', function () {
                return self::query()
                ->select('id', 'batch_date') 
                ->where('bootcamp_id', '!=', null)
                ->where('bootcamp_name', '!=', null)
                ->where('bootcamp_id', '!=', 0)
                ->groupBy('bootcamp_id')
                ->get(['id', 'bootcamp_id', 'bootcamp_name']);
            });
        });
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
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return BelongsTo
     */
    public function bootcamp(): BelongsTo
    {
        return $this->belongsTo(Bootcamp::class, 'bootcamp_id');
    }

    /**
     * @return BelongsTo
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    /**
     * @return BelongsTo
     */
    public function referencePackage(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'reference_package');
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
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class);
    }

    public function courseOptionalQuestionAnswers()
   {
     return $this->hasMany(MockAnswer::class);
   }


    /**
     * @return int
     */
    public function getWrittenAssignmentsExerciseCountAttribute(): int
    {
        return $this->studentAssignments()
            ->whereRelation(
                'assignment',
                'assignment_type',
                '=',
                Assignment::TYPE_WRITTEN
            )
            ->sum('number_of_exercises');
    }

    /**
     * @return HasMany
     *
     */
    public function studentAssignments(): HasMany
    {
        return $this->hasMany(StudentAssignment::class, 'enrollment_id');
    }

    /**
     * @return int
     */
    public function getSubjectiveAssignmentsExerciseCountAttribute(): int
    {
        return $this->studentAssignments()
            ->whereRelation(
                'assignment',
                'assignment_type',
                '=',
                Assignment::TYPE_SUBJECTIVE
            )
            ->sum('number_of_exercises');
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
    public function batchAssigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'batch_assigned_by');
    }

    /**
     * @return HasMany
     */
    public function npsform(): HasMany
    {
        return $this->hasMany(NPSForm::class, 'enrollment_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentCSATForm(): HasMany
    {
        return $this->hasMany(AssignmentCSATForm::class, 'enrollment_id');
    }

    /**
     * @return HasMany
     */
    public function assignmentLogMapping(): HasMany
    {
        return $this->hasMany(AssignmentLogMapping::class, 'enrollment_id');
    }

    /**
     * @return HasOne
     */
    public function first_assignment_send_log(): HasOne
    {
        return $this->hasOne(FirstAssignmentSendLog::class, 'enrollment_id');
    }

    /**
     * @return HasMany
     */
    public function bookDeliveryLog(): HasMany
    {
        return $this->hasMany(BookDeliveryLog::class, 'enrollment_id');
    }

    /**
     * @return MorphMany
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(DeactivatingComment::class, 'commentable');
    }

    /**
     * @return HasManyThrough
     */
    public function books(): HasManyThrough
    {
        return $this->hasManyThrough(
            Book::class,
            BootcampBook::class,
            'bootcamp_id',
            'id',
            'bootcamp_id',
            'book_id'
        );
    }

     /**
     * @return BelongsTo
     */
    public function edmingleBatch()
    {
        return $this->belongsTo(EdmingleBatch::class, 'edmingle_batch_id');
    }
}
