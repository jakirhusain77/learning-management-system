<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;

class ExportLargeEnrollmentsCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollments:export-large-csv';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $user = User::query()
            ->where('email', '=', 'dipanjan@lawsikho.in')
            ->first();
        $filename = 'enrollments-' . time() . $user->id . '.csv';

        $fileS3Path = 'exports/tmp/enrollments';

        $data = [
            'user_name' => $user->full_name,
            'csv_from_listing' => 'Enrollment',
            'subject1' => 'Enrollment CSV Export Started',
            'subject2' => 'Enrollment CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Enrollment Code',
            'Student Name',
            'Student Email',
            'Student Phone',
            'Course Name',
            'Batch',
            'Status'
        ]);

        $this->getEnrollments()->each(function ($enrollment) use ($handle) {
            fputcsv($handle, [
                $enrollment->enrollment_code,
                $enrollment->student->full_name,
                $enrollment->student->email,
                $enrollment->student->phone,
                $enrollment->course->course_name,
                $enrollment->batch->batch_date ?? null,
                $enrollment->status === Enrollment::ACTIVE
                    ? 'ACTIVE'
                    : 'DEACTIVE'
            ]);
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $user->notifyNow(
            new EnrollmentCsvCompletedNotification($s3FileUrl, $user)
        );

        Mail::to($user->email)->send(
            new EnrollmentCSVCompletedMail(data: $data)
        );

        return 0;
    }

    /**
     * @return LazyCollection
     */
    private function getEnrollments(): LazyCollection
    {
        return Enrollment::query()
            ->orderByDesc('id')
            ->lazy(200);
    }
}
