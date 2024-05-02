<?php

namespace Modules\StudentBookACall\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Modules\StudentBookACall\Emails\MeetingCsvCompletedMail;
use Modules\StudentBookACall\Notifications\MeetingCsvCompletedNotification;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\Student\Entities\Student;
use Modules\StudentBookACall\Entities\BookACallMeeting;
use Modules\StudentBookACall\Entities\BookACallMeetingBooking;
use Modules\StudentBookACall\Entities\BookACallUserEvent;

class MeetingsCsvExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $userId;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, $userId)
    {
        $this->user = $user;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $filename = 'meetings-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/meetings';

        // Use Laravel's Storage facade
        $storageInstance = Storage::disk('s3');
        $localFileName = storage_path("tmp/{$filename}");

        // Open file handle for writing
        $handle = fopen($localFileName, 'w');

        // Write CSV header
        fputcsv($handle, [
            'Title',
            'Description',
            'Start Time',
            'End Time',
            'Event Id',
            'Student'
        ]);

        // Fetch instructors
        $meetings = BookACallMeeting::where('instructor_id', $this->userId)->get();
        // Write data to CSV
        foreach ($meetings as $meeting) {

            fputcsv($handle, [
                $meeting->meeting_title,
                $meeting->meeting_description,
                $meeting->start_time,
                $meeting->end_time,
                $meeting->event_id,
                $meeting->student_id,

            ]);
        }

        // Store file in S3
        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        // Get URL of stored file
        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);

        // Notify user
        $this->user->notifyNow(
            new MeetingCsvCompletedNotification($s3FileUrl, $this->user)
        );

        // Send email
        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Meeting',
            'subject1' => 'Meeting CSV Export Started',
            'subject2' => 'Meeting CSV Export file Download',
            'file_name' => $filename,
            'path' => $s3FileUrl
        ];

        Mail::to($this->user->email)->send(
            new MeetingCsvCompletedMail($data)
        );

        // Delete local temporary file
        File::delete($localFileName);
    }


    /**
     * @return LazyCollection
     */
    private function getMeeting(): LazyCollection
    {
        return BookACallMeeting::query()
            ->where('instructor_id', $this->user->id)
            ->when(
                Arr::has($this->request, 'search'),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'instructor_id',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        );
                })
            )

            ->latest('id')
            ->lazy();
    }
}
