<?php
namespace Modules\Course\Entities;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MockQuestion extends Model
{
    use HasFactory;
    protected $table = 'course_optional_questions';

    protected $fillable = [
        'course_id',
        'question',
        'is_mandatory',
        'status',
        'created_by',
        'updated_by'
    ];

    // Define relationships, if any
    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
