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
    public static function countMissedMeetings($instructorId)
    {

        return self::where('meeting_status', 'MISSED')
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
        $now = Carbon::now($timezone)->startOfDay();

        // Get the start of tomorrow's date
        $tomorrow = $now->copy()->addDay();

        // Query upcoming meetings for the specified instructor
        return self::where('start_time', '>=', $tomorrow->toDateString())
                ->where('instructor_id', $instructorId)
                ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                ->count();
    }


  public static function countTodayMeetings($timezone, $instructorId)
    {
        $now = Carbon::now($timezone);
        $todayDate = $now->toDateString();
        return self::whereDate('start_time',$todayDate)
                    ->where('instructor_id', $instructorId)
                    ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                    ->count();
    }



   public static function countPassedMeetings($timezone, $instructorId)
    {
         $now = Carbon::now($timezone);

        return self::where('start_time', '<', $now->toDateString())
                ->where('instructor_id', $instructorId)
                ->whereNotIn('meeting_status', ["CANCELLED","MISSED"])
                ->count();
    }




}
