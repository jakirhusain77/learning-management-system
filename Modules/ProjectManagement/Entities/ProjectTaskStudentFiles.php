<?php

namespace Modules\ProjectManagement\Entities;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\ProjectManagement\Database\factories\ProjectTaskStudentFilesFactory;
use Modules\Student\Entities\Student;

class ProjectTaskStudentFiles extends Model
{
    use HasFactory;

    protected $table = 'projects_tasks_student_files';

    protected static function newFactory()
    {
        return ProjectTaskStudentFilesFactory::new();
    }
    
    /**
     * @return BelongsTo
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
