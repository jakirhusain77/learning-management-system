<?php

namespace Modules\StudentBookACall\Jobs;

use App\Models\User;
use Facade\FlareClient\Stacktrace\File;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\StudentBookACall\Emails\TeamCSVCompletedMail;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Notifications\TeamCsvCompletedNotification;

class TeamCsvExportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    private $request;
    private $user;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(array $request, User $user)
    {
        $this->request = $request;
        $this->user = $user;
    }


    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'teams-' . time() . $this->user->id . '.csv';
        $fileS3Path = 'exports/tmp/teams';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Teams',
            'subject1' => 'Team CSV Export Started',
            'subject2' => 'Team CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Title',
            'Type'
        ]);

        $this->getTeam()->each(function ($team) use (
            $handle
        ) {
            fputcsv($handle, [
                $team->title,
                $team->type,
            ]);
        });

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        // File::delete($localFileName);

        // Notify user
        $this->user->notifyNow(
            new TeamCsvCompletedNotification($s3FileUrl, $this->user)
        );

        Mail::to($this->user->email)->send(
            new TeamCSVCompletedMail($data)
        );
    }


    /**
     * @return LazyCollection
     */
    private function getTeam(): LazyCollection
    {
        return Team::query()
            ->where('id', '!=', null)
            ->when(
                Arr::has($this->request, 'search'),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'title',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        )
                        ->orWhere(
                            'type',
                            'LIKE',
                            '%' . $this->request['search'] . '%'
                        );
                })
            )
            ->latest('id')
            ->lazy();
    }
}
