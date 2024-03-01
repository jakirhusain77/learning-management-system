<?php

namespace Modules\StudentDashboardManagement\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Modules\StudentDashboardManagement\Entities\StudentDashboardJourneyStepsMapping;

class StudentDashboardManagementCsvDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
            'Accepted',
            'Rejeceted',
            'Batch',
            'Course/Bootcamp/Package',
        ]);

        $this->getData()->each(function ($data) use ($handle) {
            fputcsv($handle, [
                $data->full_name,
                $data->email,
                $data->phone,
                $data->reg_code,
                $data->current,
                $data->accepted,
                $data->rejected,
                $data->batch,
                $data->course

            ]);

        });
    }

    /**
     * @return LazyCollection
     */
    public function getData() :LazyCollection
    {
        return StudentDashboardJourneyStepsMapping::query()
            ->searchandFilter($this->request)
            ->with(['students', 'subject'])
            ->latest('id')
            ->lazy();
        

    }
}
