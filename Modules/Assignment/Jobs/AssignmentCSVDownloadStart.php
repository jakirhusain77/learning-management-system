<?php

namespace Modules\Assignment\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Storage;
use Modules\Assignment\Entities\Assignment;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Modules\Assignment\Emails\AssignmentCSVCompleteMail;
use Modules\Assignment\Notifications\AssignmentCSVCompleteNotification;
use Modules\User\Emails\UserCSVCompleteMail;
use Modules\User\Notifications\UserCSVCompleteNotification;
use Carbon\Carbon;

class AssignmentCSVDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected User $user,
        protected array $request,
        protected array $data,
        protected int $course_id,
    ) {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $filename = 'assignments-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/assignments';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'assignment',
            'subject1' => 'Assignment CSV export Started',
            'subject2' => 'Assignment CSV export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Topic',
            'Code',
            'Type',
            'Word Count',
            'Status',
            'Number of exercises',
            'Added Date'
        ]);

        $this->getAssignment()->each(function ($assignment) use ($handle) {

            $tagNames = $assignment->tags->pluck('name')->implode(', ');

            $AddedDate = Carbon::parse($assignment->created_at)->format('d M, Y g:i A');

            fputcsv($handle, [
                $assignment->topic?->title,
                $assignment->assignment_code,
                ($assignment->assignment_type == 1) ? 'WRITTEN' : 'SUBJECTIVE',
                $assignment->word_count,
                ($assignment->status == 1) ? 'Active' : 'Inactive',
                $assignment->number_of_exercises,
                $AddedDate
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

        $this->user->notifyNow(
            new AssignmentCSVCompleteNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new AssignmentCSVCompleteMail(data: $data)
        );
    }

    public function getAssignment()
    {
        $data = collect($this->data);
        // dd($this->request);
        return Assignment::query()
            ->where('course_id', $this->course_id)
            ->groupBy('topic_id')
            ->withSearchAndFilters($this->request, $data)
            ->latest('id')
            ->lazy();
    }
}
