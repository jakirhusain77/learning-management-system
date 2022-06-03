<?php

namespace Modules\StudentAssignment\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FirstAssignmentSendLog extends Model
{
    use HasFactory;

    protected $fillable = [];
    
    protected $table = "first_assignment_send_log";

    public const status_1 = 'A';
    public const status_2 = 'D';
}
