<?php

namespace Modules\StudentBookACall\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookACallMeeting extends Model
{
    use HasFactory,SoftDeletes;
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
        'studentResponses',
        'type'
    ];

    protected $casts = [
        'start' => 'datetime',
        'end' => 'datetime',
        'metadata' => 'json',
        'attendees' => 'json',
        'studentResponses' => 'array'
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


}
