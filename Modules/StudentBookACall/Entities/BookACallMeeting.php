<?php

namespace Modules\StudentBookACall\Entities;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;

class BookACallMeeting extends Model
{
    use HasFactory;
    public const DELETED_EVENT = '0';
    public const ACTIVE_EVENT = '1';

    protected $fillable = [
        'meeting_id',
        'meeting_link',
        'meeting_date',
        'meeting_status',
        'student_id',
        'instructor_id',
        'student_comment',
        'student_option',
        'instructor_comment',
        'instructor_option',
    ];

    protected $casts = [
        'start' => 'datetime',
        'end' => 'datetime',
        'metadata' => 'json',
        'attendees' => 'json',
    ];

    const STATUS_ON_SCHEDULE = 'On Schedule';
    const STATUS_INSTRUCTOR_MISSED = 'Instructor Missed';
    const STATUS_STUDENT_MISSED = 'Student Missed';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function event()
    {
        return $this->belongsTo(BookACallUserEvent::class, 'event_id', 'event_id');
    }

    /**
     * Get count of all meetings.
     *
     * @return int
     */
    public static function countAllMeetings()
    {
        return self::count();
    }

    /**
     * Get count of missed meetings.
     *
     * @return int
     */
    public static function countMissedMeetings()
    {
        return self::where('meeting_status', '!=', self::STATUS_ON_SCHEDULE)->count();
    }

    /**
     * Get count of student missed meetings.
     *
     * @return int
     */
    public static function countStudentMissedMeetings()
    {
        return self::where('meeting_status', self::STATUS_STUDENT_MISSED)->count();
    }

    /**
     * Get count of instructor missed meetings.
     *
     * @return int
     */
    public static function countInstructorMissedMeetings()
    {
        return self::where('meeting_status', self::STATUS_INSTRUCTOR_MISSED)->count();
    }

    /**
     * Get count of upcoming meetings.
     *
     * @return int
     */
    public static function countUpcomingMeetings()
    {
        return self::where('meeting_status', self::STATUS_ON_SCHEDULE)
            ->where('meeting_date', '>=', Carbon::now())
            ->count();
    }

    /**
     * Scope a query to include meetings that are on schedule.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOnSchedule($query)
    {
        return $query->where('meeting_status', self::STATUS_ON_SCHEDULE);
    }

    /**
     * Scope a query to include meetings where instructor missed.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeInstructorMissed($query)
    {
        return $query->where('meeting_status', self::STATUS_INSTRUCTOR_MISSED);
    }

    /**
     * Scope a query to include meetings where student missed.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeStudentMissed($query)
    {
        return $query->where('meeting_status', self::STATUS_STUDENT_MISSED);
    }
}
