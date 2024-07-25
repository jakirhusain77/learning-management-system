<?php

namespace Modules\StudentBookACall\Jobs;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\StudentBookACall\Emails\InstructorCSVCompletedMail;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Notifications\InstructorCsvCompletedNotification;

class InstructorCsvExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'instructors-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/instructor';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Instructor',
            'subject1' => 'Instructor CSV Export Started',
            'subject2' => 'Instructor CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Instructor Name',
            'Email',
            'Phone Number',
            'Todays Meeting',
            'Upcoming Meeting',
            'Cancelled Meeting',
            'Passed Meeting',
            'test'
        ]);

        $this->getPerformanceCoaches()->each(function ($instructor) use (
            $handle
        ) {

            $today = Carbon::today()->toDateString();
            // Initialize counters
            $cancelledCalls = 0;
            $instructorMissedCount = 0;
            $upcomingCalls = 0;
            $instructorTodayCount = 0;
            $passedCalls = 0;


            $activeMeetings = $instructor->meetings;
            foreach ($activeMeetings as $meeting) {

                if ($meeting->meeting_status === 'CANCELLED') {
                    $cancelledCalls++;
                    continue;
                }

                if ($meeting->meeting_status === 'MISSED') {
                    $instructorMissedCount++;
                    continue;
                }

                if ($meeting->meeting_date == $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
                    $instructorTodayCount++;
                }

                if ($meeting->meeting_date < $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
                    $passedCalls++;
                }

                if ($meeting->meeting_date > $today && $meeting->meeting_status != 'MISSED' && $meeting->meeting_status != 'CANCELLED') {
                    $upcomingCalls++;
                }
            }

            fputcsv($handle, [
                $instructor->full_name,
                $instructor->email,
                $instructor->phone ?? '',
                $instructorTodayCount,
                $upcomingCalls,
                $cancelledCalls,
                $passedCalls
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

        // Notify user
        $this->user->notifyNow(
            new InstructorCsvCompletedNotification($s3FileUrl, $this->user)
        );

        Mail::to($this->user->email)->send(
            new InstructorCSVCompletedMail($data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getPerformanceCoaches(): LazyCollection
    {
        $allTeamMembers = [];
        if (!empty($this->request['teamIds']) && is_array($this->request['teamIds'])) {
            $teamMembers = Team::whereIn('team_id', $this->request['teamIds'])->get();

            foreach ($teamMembers  as $team) {
                $members = explode(",", $team->team_members);
                $allTeamMembers = array_merge($allTeamMembers, $members);
            }
        }

        return User::query()
            ->where('status', '!=', User::USER_DISABLED)
            ->when(
                Arr::has($this->request, 'search'),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'full_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'first_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'last_name',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        );
                })
            )
            ->when(
                count($allTeamMembers),
                fn (Builder $builder) => $builder->where(function ($query) use ($allTeamMembers) {
                    $query->whereIn('meeting_id', $allTeamMembers);
                })
            )
            ->with('meetings')
            ->whereNotNull('meeting_id')
            ->latest('id')
            ->lazy();
    }
}
