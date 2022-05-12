<?php

namespace Modules\ProjectManagement\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\ProjectManagement\Http\Traits\kanboardTrait;

class StudentTaskCreationJob implements ShouldQueue
{
    use Dispatchable,
        InteractsWithQueue,
        Queueable,
        SerializesModels,
        kanboardTrait;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected array $data)
    {
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws RequestException
     */
    public function handle(): void
    {
        foreach ($this->data['student_ids'] as $student) {
            $this->data['owner_id'] = $student;
            $response = $this->createTask($this->data);
            //            if (in_array('fileName', $this->data, true)) {
            //                $file = storage_path(
            //                    'storage/public/project/task/temp/files/' .
            //                        $this->data['fileName']
            //                );
            //                $this->createTaskFile(
            //                    $this->data['project_id'],
            //                    $response->json('result'),
            //                    $this->data['fileName'],
            //                    base64_encode(get)
            //                );
            //            }
        }
    }
}
