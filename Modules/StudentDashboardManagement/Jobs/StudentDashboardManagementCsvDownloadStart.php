<?php

namespace Modules\StudentDashboardManagement\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;
use Modules\StudentDashboardManagement\Http\Traits\StudentDashboardManagementTrait;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\StudentDashboardManagement\Emails\StudentDashboardCSVCompletedMail;
use Modules\StudentDashboardManagement\Notifications\StudentDashboarCSVCompeletedNotification;
use Illuminate\Support\Facades\Mail;


class StudentDashboardManagementCsvDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, 
    SerializesModels,
    StudentDashboardManagementTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected User $user,
        protected array $request
    )
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $fileName = 'student-dashboard-management' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/student-dashboard-management';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Student Dashboard Management',
            'subject1' => 'Student Dashboard Management CSV Export Started',
            'subject2' => 'Student Dashboard Management CSV Export file Download',
            'file_name' => $fileName
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$fileName}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Full_name',
            'Email',
            'Phone',
            'Reg_code',
            'CurrentStep',
            'type',
            'Course/Bootcamp/Package',
        ]);
        
        $this->getData()->each(function ($data) use ($handle) {
                // Get enrollment for the current data
        $enrollment = $this->getEnrollment($data, $data->subject_type, $data->subject_id, $data->student_id);

            fputcsv($handle, [
                $data->students?->full_name,
                $data->students?->email,
                $data->students?->phone,
                $data->students?->reg_code,
                $this->getCurrentParentStep($enrollment?->dashboard_journey_steps, $data->step_id, $data->status),
                $this->getType($data->subject_type),
                $this->getType($data->subject_type) == 'Course' ? $data->subject?->course_name : $data->subject?->name,
            ]);

        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $fileName
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $fileName);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new StudentDashboarCSVCompeletedNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new StudentDashboardCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    public function getData() :LazyCollection
    {
        return StudentDashboardJourneyStepsMapping::query()
            ->select('id', 'student_id', 'status', 'subject_type', 'subject_id', 'step_id')
            ->whereIn('step_id', function($query) {
                $query->select(DB::raw('MAX(step_id)'))
                    ->from('student_dashboard_journey_steps_mapping')
                    ->groupBy('student_id', 'subject_type', 'subject_id');
            })
            ->searchandFilter($this->request)
            ->with(['students', 'subject'])
            ->latest('id')
            ->lazy();
    }

    private function getType($subjectType)
    {
        $string = $subjectType;
        $lastBackslashPosition = strrpos($string, '\\');
        $lastWord = substr($string, $lastBackslashPosition + 1);

        return  $lastWord; 
    }

    private function getEnrollment($data, $subject_type, $subject_id, $student_id)
    {
        $type = $this->getType($subject_type);
        $subjectId = $subject_id;

        return $data?->students?->enrollments()
            ->when($type == 'Course', function ($query) use ($subject_id) {
                return $query->where('course_id', $subject_id)
                            ->where('type', 1);
            })
            ->when($type == 'Bootcamp', function ($query) use ($subject_id) {
                return $query->where('bootcamp_id', $subject_id)
                            ->where('type', 3);
            })
            ->when($type == 'Package', function ($query) use ($subject_id) {
                return $query->where('package_id', $subject_id)
                            ->where('type', 2);
            })
            ->first();
    }
}
