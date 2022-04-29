<?php

namespace Modules\Notification\Http\Traits;

use Modules\Notification\Jobs\CreateNotificationForAll;
use App\Mail\NotificationMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Notification\Repositories\Interfaces\NotificationRepositoryInterface;
use Log;
use Illuminate\Support\Facades\Mail;
use Modules\Notification\Mail\CreateNotificationMail;
use Modules\Student\Entities\Student;

trait NotificationTrait{
    

    public function create_notification_for_specific_range(Request $request)
    {
        $result = [
            'student_id' => explode(",",$request->student_id[0])
        ];
        return $result;
    }

   
    public function create_notification_for_all()
    {


        for ($i=0; $i<20; $i++) { 

            $student = Student::findOrFail( rand(1,20) ); 
            CreateNotificationForAll::dispatch($student);

            
            
        }

        return 'Dispatched orders';
        
        
    }
}