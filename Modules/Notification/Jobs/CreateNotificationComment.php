<?php

namespace Modules\Notification\Jobs;

use App\Models\User;
use DB;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Mail\CreateNotificationCommentMail;
use Modules\Student\Entities\Student;

class CreateNotificationComment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $result; // notification id
    public $data; // requested data
    public $user; // logged in suer
    public $parent; // parent_id

    public function __construct($result, array $data, $parent, User $user)
    {
        $this->result = $result;
        $this->data = $data;
        $this->parent = $parent;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Redis::throttle('any_key')
            ->allow(2)
            ->every(1)
            ->then(
                function () {
                    DB::transaction(function () {
                        // send mail to the correspond users
                        $users = NotificationUser::where(
                            'notification_id',
                            $this->result
                        )->get();

                        if (count($users) > 0) {
                            foreach ($users as $val) {
                                $email = Student::where(
                                    'id',
                                    $val->user_id
                                )->first();
                                $data['title'] = 'New Comment Added';
                                $data['content'] = $this->data['comment'];
                                $data['user_name'] = $this->user->full_name;
                                $data['student'] = $email;
                                Mail::to($email->email)->cc(env('ADMIN_EMAIL_ID'))->queue(
                                    new CreateNotificationCommentMail($data)
                                );
                            }
                        }
                    });

                    // $recipient = 'fahimsultan4@gmail.com';
                    // Mail::to($recipient)->send(new CreateNotificationMail());
                    // Log::info('Emailed order ');
                },
                function () {
                    // Could not obtain lock; this job will be re-queued
                    return $this->release(2);
                }
            );
    }
}
