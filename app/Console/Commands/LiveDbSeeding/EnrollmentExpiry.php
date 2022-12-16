<?php

namespace App\Console\Commands\LiveDbSeeding;

use App\MigrationsHelpers\TopicMigration;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AssignmentCSATFormReasonsSeeder;
use Database\Seeders\CountrySeeder;
use Database\Seeders\CoursePlanTypeSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EvaluatorCSATFormReasonSeeder;
use Database\Seeders\PermissionSeederForLiveDataMigration;
use Database\Seeders\StateSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;
use Modules\Assignment\Entities\Assignment;
use Modules\AssignmentTag\Entities\Tag;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Entities\CourseBook;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Bootcamp\Entities\BootcampBook;
use Modules\Class\Entities\ClassCourseBatch;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\Classes;
use Modules\Class\Entities\ClassExpert;
use Modules\Class\Entities\ClassHost;
use Modules\Class\Entities\ClassOccurranceDate;
use Modules\Class\Entities\ClassPackage;
use Modules\Class\Entities\ClassTopicAndType;
use Modules\ClassCSAT\Entities\ClassCSATForm;
use Modules\ClassCSAT\Entities\ClassCSATFormReason;
use Modules\ClassCSAT\Entities\ClassCSATFormReasonMaping;
use Modules\Course\Entities\Course;
use Modules\Course\Entities\CourseEvaluatorMapping;
use Modules\Course\Entities\CourseMentorMapping;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseCategory\Entities\CourseCategory;
use Modules\CourseCategoryCriteria\Entities\CourseCategoryCriteria;
use Modules\CourseCriteria\Entities\CourseCriteria;
use Modules\CourseFaq\Entities\CourseFaq;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Entities\EnrollmentCSVReport;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Enrollment\Http\Controllers\EnrollmentController;
use Modules\InternalNotes\Entities\InternalNotesHistory;
use Modules\InternalNotes\Entities\StudentInternalNotes;
use Modules\Notification\Entities\BatchNotification;
use Modules\Notification\Entities\ChannelNotification;
use Modules\Notification\Entities\CourseNotification;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationCategory;
use Modules\Notification\Entities\NotificationChannel;
use Modules\Notification\Entities\NotificationComment;
use Modules\Notification\Entities\NotificationTag;
use Modules\Notification\Entities\NotificationTags;
use Modules\Notification\Entities\PackageNotification;
use Modules\NPS\Entities\NPSFormReason;
use Modules\Package\Entities\Package;
use Modules\Package\Entities\PackageCourseMapping;
use Modules\ProjectManagement\Entities\Project;
use Modules\ProjectManagement\Entities\ProjectCategory;
use Modules\ProjectManagement\Entities\ProjectMentor;
use Modules\ProjectManagement\Entities\ProjectTaskStudentFiles;
use Modules\Result\Entities\Result;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Role\Entities\Role;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\Topic\Entities\Topic;
use Modules\Topic\Entities\TopicDocDetail;

class LiveDataMigrate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollment_expiry:migrate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is for enrollment expiry date update';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->displayMemoryUses('Starting Migration');

        //Migrate Courses
        $this->enrollmentExpiryMigration();

        return 0;
    }

    public function displayMemoryUses($title)
    {
        $size = memory_get_usage(true);
        $unit = ['b', 'kb', 'mb', 'gb', 'tb', 'pb'];
        $result = @round($size / pow(1024, ($i = floor(log($size, 1024)))), 2) . ' ' . $unit[$i];
        $this->info('Memory Uses: ' . $title . ' : ' . $result);
    }

    private function enrollmentExpiryMigration(): void
    {
        $this->alert('Enrollment Expiry migration Started ');

        $enrollment = Enrollment::whereNotNull('batch_id')->where('type', '!=', Enrollment::PACKAGE_ENROLLMENT)->whereNull('enrollment_expire_at')->orderBy('id', 'DESC')->cursor();
        foreach($enrollment as $value){
            $course_expiry = $value->course->duration_days;
            if($course_expiry){
                $expiry_date = Carbon::make(
                    $value->enrollment_code_created_at
                )?->addDays($course_expiry);
    
                Enrollment::where('id', $value->id)->update([
                    'enrollment_expire_at' => $expiry_date
                ]);
            }
        }

        $this->alert('Enrollment Expiry migration ended ');
    }
}
