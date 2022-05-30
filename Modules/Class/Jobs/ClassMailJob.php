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

            $student_details = Student::query()
                            ->whereRelation('classParticipants',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'classOccurranceDate',
                                    fn(Builder $builder) => $builder->whereRelation(
                                        'classes',                            
                                        'id',
                                        $this->class_id
                                    )
                                )
                            )
                            ->get(['id','full_name','email'])->toArray();

            
            foreach($student_details as $key => $val){
                $data['title'] = $this->title;
                $data['content'] = $this->mail_content;
                $data['user_name'] = $val['full_name'];
                Mail::to($val['email'])->queue(new ClassCreateMail(data: $data));
            }   

            // Create Notification
            create_notification($this->title, $this->mail_content,$this->class_id, $this->user);


            // DB::transaction(function () {
            //     // table => 'notification'
            //     $notification = new Notification();
            //     $notification->title = $this->data['title'];
            //     $notification->content = $this->data['content'];
            //     $notification->category_id = $this->data['category_id'];
            //     $notification->created_by = $this->user->id;
            //     if($this->data['radio'] == 'now'){
            //         $notification->sent_at = now();
            //         $notification->scheduled_time = now();
            //     } else{
            //         $notification->scheduled_time = date('Y-m-d H:i:s',strtotime($this->data['scheduled_time']));
            //     }
            //     $notification->save();
            //     DB::transaction(function () {
            
            //     $notification_id = $notification->id;

            //     // table => 'notification_tag'
            //     $notification_tag = new NotificationTag();
            //     $notification_tag->notification_id = $notification_id;
            //     $notification_tag->tag_id = $this->data['tag_id'];
            //     $notification_tag->save();

            //     // table => 'channel_notification'
            //     $notification_channel = new ChannelNotification();
            //     $notification_channel->notification_id = $notification_id;
            //     $notification_channel->channel_id = $this->data['channel_id'];
            //     $notification_channel->save();

            //     for($i=0;$i<count($this->result);$i++){
            //         // table => 'notification_user'
            //         $notification_user = new NotificationUser();
            //         $notification_user->notification_id = $notification_id;
            //         $notification_user->user_id = $this->result[$i]->id;
            //         $notification_user->save();
            //     }

            //     if(isset($this->data['course_id'])){
            //         $course_id = explode(",",$this->data['course_id'][0]);
            //         for($j=0;$j<count($course_id);$j++){
            //             // table => 'course_notification'
            //             $course_notification = new CourseNotification();
            //             $course_notification->notification_id = $notification_id;
            //             $course_notification->course_id = $course_id[$j];
            //             $course_notification->save();
            //         }
            //     }

            //     if(isset($this->data['batch_id'])){
            //         $batch_id = explode(",",$this->data['batch_id'][0]);
            //         for($j=0;$j<count($batch_id);$j++){
            //             // table => 'batch_notification'
            //             $batch_notification = new BatchNotification();
            //             $batch_notification->notification_id = $notification_id;
            //             $batch_notification->batch_id = $batch_id[$j];
            //             $batch_notification->save();
            //         }
            //     }

            //     if(isset($this->data['package_id'])){
            //         $package_id = explode(",",$this->data['package_id'][0]);
            //         for($j=0;$j<count($package_id);$j++){
            //             // table => 'package_notification'
            //             $package_notification = new PackageNotification();
            //             $package_notification->notification_id = $notification_id;
            //             $package_notification->package_id = $package_id[$j];
            //             $package_notification->save();
            //         }
            //     }
            // });
        }, function () {
            // Could not obtain lock; this job will be re-queued
            return $this->release(2);
        });
    }
}
