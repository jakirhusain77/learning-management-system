<?php

namespace Modules\Notification\Http\Traits;

use Modules\Notification\Jobs\CreateNotificationForAll;
use App\Mail\NotificationMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Log;
use Illuminate\Support\Facades\Mail;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Entities\NotificationUser;
use Modules\Notification\Http\Resources\StudentNotificationResource;
use Modules\Notification\Mail\CreateNotificationMail;
use Modules\Student\Entities\Student;

trait NotificationTrait{
    
    private NotificationRepositoryInterface $notificationRepo;

    public function __construct(
        NotificationRepositoryInterface $notificationRepo,
    ) {
        $this->notificationRepo = $notificationRepo;
    }

    public function create_notification_for_specific_range(Request $request)
    {
        $result = [
            'student_id' => explode(",",$request->student_id[0])
        ];
        // return count($result['student_id']);
        $notification = new Notification();
        $notification->title = $request->title;
        $notification->content = $request->content;
        $notification->category_id = $request->category_id;
        $notification->created_by = auth()->user()->id;
        $notification->save();

        $notification_id = $notification->id;
        for($i=0;$i<count($result['student_id']);$i++){
            $notification_user = new NotificationUser();
            $notification_user->notification_id = $notification_id;
            $notification_user->user_id = $result['student_id'][$i];
            $notification_user->save();
        }
    }


     /**
     * @return AnonymousResourceCollection
     */
    public function create_notification_for_all(Request $request)
    {
        $data = $request->all();
        $result = StudentNotificationResource::collection(
            $this->notificationRepo->allStudentWithSearch()
        );
        
        

        // for ($i=0; $i<count($result); $i++) { 

            // $student = Student::findOrFail( $result[$i]->id ); 
            CreateNotificationForAll::dispatch($result, $data, auth()->user());   
        // }
        return 'Creating Notification';
    }
}