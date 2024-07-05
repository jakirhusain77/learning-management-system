<?php

namespace Modules\StudentAssignment\Entities;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentCSAT\Entities\AssignmentCSATForm;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Result\Entities\CourseFeaturedAssignmentMapping;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\StudentResultVideoMapping;
use Modules\Topic\Entities\Topic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\InteractsWithMedia;

class StudentAssignmentView extends Model
{
    use HasFactory, InteractsWithMedia,SoftDeletes;

    protected $fillable = [];

    protected $table = 'student_assignments_view';

    protected static function newFactory()
    {
        // return \Modules\StudentAssignment\Database\factories\StudentAssignmentViewFactory::new();
    }

    public const STATUS_DEACTIVE = 0;
    public const STATUS_ACTIVE = 1;
    public const STATUS_PENDING = 2;
    public const STATUS_SUBMITTED = 3;
    public const STATUS_RESUBMITTED = 4;
    public const STATUS_EVALUATED = 5;

    public const RESUBMIT_COUNTER = 4;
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
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }


    /**
     * @return BelongsTo
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return Model|null
     */
    public function active_result(): ?Model
    {
        return $this->results()
            ->where('status', Result::ACTIVE)
            ->first();
    }

    /**
     * @return HasMany
     */
    public function results(): HasMany
    {
        return $this->hasMany(Result::class, 'assignment_id');
    }

    /**
     * @return HasMany
     */
    public function courseFeaturedAssignmentMapping(): HasMany
    {
        return $this->hasMany(
            CourseFeaturedAssignmentMapping::class,
            'assignment_id'
        );
    }

    /**
     * @return HasMany
     */
    public function studentResultVideoMapping(): HasMany
    {
        return $this->hasMany(
            StudentResultVideoMapping::class,
            'assignment_id'
        );
    }

    /**
     * @return HasOne
     */
    public function assignmentCsatForm(): HasOne
    {
        return $this->hasOne(AssignmentCSATForm::class, 'assignment_id', 'id');
    }


    /**
     * @return BelongsTo
     */

    public function topics(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'topic_id');
    }

    /**
     * @return BelongsTo
     */
    public function courses(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo
     */

    public function batches(): BelongsTo
    {
        return $this->belongsTo(CourseBatch::class, 'batch_id');
    }


    public function scopeSearchAndFilters(
        Builder $query,
        array $filters
    ): Builder {
        $search = trim(request('search'));

        return $query
            ->join('students', 'student_assignments_view.student_id', '=', 'students.id')
            ->join('enrollments', 'student_assignments_view.enrollment_id', '=', 'enrollments.id')
            ->where('student_assignments_view.deleted_at', '=', null)
            ->when(
                !is_null(request('course_batch_id')),
                fn (Builder $builder) => $builder->whereIn(
                    'student_assignments_view.batch_id',
                    request('course_batch_id')

                )
            )
            ->when(
                !is_null(request('course_id')),
                fn (Builder $builder) => $builder->whereIn(
                    'student_assignments_view.course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('topic_id')),
                fn (Builder $builder) => $builder->whereIn(
                    'student_assignments_view.topic_id',
                    request('topic_id')
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('student_assignments_view.created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('student_assignments_view.created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn (Builder $builder) => $builder->where(
                    'student_assignments_view.created_atDD',
                    '<',
                    Carbon::make(request('date_to'))->addDays()
                )
            )
            ->when(
                !is_null(request('status')) &&
                    request('status') != 6 &&
                    request('status') != 2,
                fn (Builder $builder) => $builder->where(
                    'student_assignments_view.status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('status')) && request('status') == 2,
                fn (Builder $builder) => $builder
                    ->where('student_assignments_view.status', '!=', 5)
                    ->where('student_assignments_view.status', '!=', 3)
                    ->where(function ($query) {
                        return $query->where(
                            'student_assignments_view.submission_last_date',
                            '>',
                            date('Y-m-d')
                        );
                    })
            )
            ->when(
                !is_null(request('status')) && request('status') == 6,
                fn (Builder $builder) => $builder
                    ->where('student_assignments_view.submission_last_date', '<', date('Y-m-d'))
                    ->where('student_assignments_view.submit_counter', 4)
            )
            ->when($search && $search !== '', function (Builder $builder) use ($search) {
                $builder->where(function (Builder $query) use ($search) {
                    $query->where('students.email', 'LIKE', '%' . $search . '%')
                        ->orWhere('students.full_name', 'LIKE', '%' . $search . '%')
                        ->orWhere('enrollments.enrollment_code', 'LIKE', '%' . $search . '%');
                });
            });
    }
}
