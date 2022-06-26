<?php

namespace Modules\Class\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Modules\Class\Emails\ClassCreateMail;
use Modules\Class\Entities\ClassParticipants;
use Modules\Notification\Jobs\CreateNotificationForAll;
use Modules\Student\Entities\Student;

class ClassMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    public $class_id;
    public $host_data;
    public $expert_data;
    public $mail_content;
    public $title;
    public $user;

    public function __construct($class_id,array $host_data,array $expert_data,$mail_content,$title,User $user)
    {
        $this->class_id = $class_id;
        $this->host_data = $host_data;
        $this->expert_data = $expert_data;
        $this->mail_content = $mail_content;
        $this->title = $title;
        $this->user = $user;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        Redis::throttle('any_key')->allow(2)->every(1)->then(function () {

            foreach($this->expert_data['email'] as $key => $val){
                $data['title'] = $this->title;
                $data['content'] = str_replace('Dear Student','Hi',$this->mail_content);
                $data['user_name'] = $this->expert_data['name'][$key];
                Mail::to($val)->queue(new ClassCreateMail(data: $data));
            }   

            foreach($this->host_data['email'] as $key => $val){
                $data['title'] = $this->title;
                $data['content'] = str_replace('Dear Student','Hi',$this->mail_content);
                $data['user_name'] = $this->host_data['name'][$key];
                Mail::to($val)->queue(new ClassCreateMail(data: $data));
            }

            // $student_details = Student::query()
            //                 ->whereRelation('classParticipants',
            //                     fn(Builder $builder) => $builder->whereRelation(
            //                             'classes',                            
            //                             'id',
            //                             $this->class_id
            //                         )
            //                 )
            //                 ->get(['id','full_name','email'])->toArray();

            
            // foreach($student_details as $key => $val){
            //     $data['title'] = $this->title;
            //     $data['content'] = $this->mail_content;
            //     $data['user_name'] = $val['full_name'];
            //     Mail::to($val['email'])->queue(new ClassCreateMail(data: $data));
            // }   

            // Create Notification
            create_notification($this->title, $this->mail_content,$this->class_id, $this->user);

        }, function () {
            // Could not obtain lock; this job will be re-queued
            return $this->release(2);
        });
    }
}
