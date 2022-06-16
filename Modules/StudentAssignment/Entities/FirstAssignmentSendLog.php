<?php

namespace Modules\StudentAssignment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Enrollment\Entities\Enrollment;

class FirstAssignmentSendLog extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected $table = "first_assignment_send_log";

    public const status_1 = 'A';
    public const status_2 = 'D';
    
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class, 'enrollment_id');
    }
}
