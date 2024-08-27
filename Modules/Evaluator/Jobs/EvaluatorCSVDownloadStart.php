<?php

namespace Modules\Evaluator\Jobs;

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
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentCsvCompletedNotification;
use Modules\Evaluator\Emails\EvaluatorCSVCompletedMail;
use Modules\Evaluator\Notifications\EvaluatorCSVCompletedNotification;

class EvaluatorCSVDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const END_TIME = ' 23:59:59';

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'evaluator-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/evaluators';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Evaluator',
            'subject1' => 'Evaluator CSV Export Started',
            'subject2' => 'Evaluator CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Evaluator Name',
            'Total Assignments',
            'Pending Assignments',
            'Backlog Assignments'
        ]);

        $this->getEvaluators()->each(function ($evaluator) use ($handle) {
            fputcsv($handle, [
                $evaluator->full_name,
                count($evaluator->evaluator_results),
                count(
                    $evaluator->evaluator_results
                        ->where('is_email_sent', '=', 0)
                        ->whereBetween('submitted_date', [
                            date('Y-m-d', strtotime('-' . 7 . ' day')),
                            date('Y-m-d') . self::END_TIME
                        ])
                ),
                count(
                    $evaluator->evaluator_results
                        ->where(
                            'submitted_date',
                            '<=',
                            date('Y-m-d', strtotime('-' . 7 . ' day')) . self::END_TIME
                        )
                        ->where('is_email_sent', '=', 0)
                )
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
            new EvaluatorCSVCompletedNotification($s3FileUrl)
        );
        
        Mail::to($this->user->email)->send(
            new EvaluatorCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getEvaluators(): LazyCollection
    {
        return User::query()
            ->where('status', '!=', User::USER_DISABLED)
            ->when(
                Arr::has($this->request, 'search'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->Where('full_name', 'LIKE', '%' . $this->request['search'] . '%')
                        ->OrWhere('first_name', 'LIKE', '%' . $this->request['search'] . '%')
                        ->Where('last_name', 'LIKE', '%' . $this->request['search'] . '%');
                })
            )
            ->when(
                Arr::has($this->request, 'evaluator_id'),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', $this->request['evaluator_id']);
                })
            )
            ->when(
                Arr::has($this->request, 'course_id'),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_results',
                    function ($query) {
                        $query->whereHas('student_assignment', function (
                            $query
                        ) {
                            $query->whereHas('enrollment', function ($query) {
                                $query->whereHas('course', function ($query) {
                                    $query->where(
                                        'id',
                                        '=',
                                        $this->request['course_id']
                                    );
                                });
                            });
                        });
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'current_date_range'),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_results',
                    function ($query) {
                        $query->whereBetween('created_at', [
                            date(
                                'Y-m-d',
                                strtotime(
                                    '-' . $this->request['current_date_range'] . ' day'
                                )
                            ),
                            date('Y-m-d') . self::END_TIME
                        ]);
                    }
                )
            )
            ->when(
                Arr::has($this->request, 'date_from') && $this->request['date_from'] !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make($this->request['date_from']);
                    if (Arr::has($this->request, 'date_to') && $this->request['date_to'] !== '') {
                        $dateTo = Carbon::make($this->request['date_to']);
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                Arr::has($this->request, 'date_to') &&
                $this->request['date_to'] !== '' &&
                !Arr::has($this->request, 'date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make($this->request['date_to'])?->addDays()
                )
            )
            ->when(
                Arr::has($this->request, 'status'),
                fn(Builder $builder) => $builder->where(
                    'status',
                    $this->request['status']
                )
            )
            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'evaluator');
            })
            ->latest('id')
            ->lazy();
    }
}
