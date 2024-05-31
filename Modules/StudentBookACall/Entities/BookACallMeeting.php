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



   public static function countMissedMeetings($instructorId)
    {
        return self::where('meeting_status', 'MISSED')
        ->where('event_status',self::ACTIVE_EVENT)
         ->where('instructor_id', $instructorId)->count();
    }
        /**
     * Get count of missed meetings.
     *
     * @return int
     */
    public static function countCancelledMeetings($instructorId)
    {
        return self::where('meeting_status', 'CANCELLED')
        ->where('event_status',self::ACTIVE_EVENT)
         ->where('instructor_id', $instructorId)->count();
    }

       /**
     * Get count of upcoming meetings.
     *
     * @return int
     */
    public static function countUpcomingMeetings($timezone, $instructorId)
    {
        // Get the current date in the specified timezone
        $now = Carbon::today($timezone);

        // Query upcoming meetings for the specified instructor
        return self::where('meeting_date', '>', $now)
                ->where('instructor_id', $instructorId)
                ->where('event_status',self::ACTIVE_EVENT)
                ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                ->count();
    }


  public static function countTodayMeetings($timezone, $instructorId)
    {
        $now = Carbon::today($timezone);
        return self::where('meeting_date',$now)
        ->where('event_status',self::ACTIVE_EVENT)
            ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                    ->where('instructor_id', $instructorId)
                    ->count();
    }



   public static function countPassedMeetings($timezone, $instructorId)
    {
        $now = Carbon::today($timezone);

        return self::where('meeting_date', '<', $now)
        ->where('event_status',self::ACTIVE_EVENT)
                ->where('instructor_id', $instructorId)
                ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                ->count();
    }

        public static function totalStudentCalls($studentId)
        {

                return self::where('student_id', $studentId)
                            ->where('event_status',self::ACTIVE_EVENT)
                        ->count();
        }


}
