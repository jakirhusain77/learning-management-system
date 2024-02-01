<?php

namespace Modules\StudentDashboard\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentDashboard\Http\Traits\StudentLmsTrait;
use Modules\StudentDashboard\Http\Resources\CalendarResourse;
use Carbon\Carbon;




class StudentLmsController extends Controller
{
    use StudentLmsTrait;
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index()
    {
        return view('studentdashboard::index');
    }

    /**
     * display calendar of listings
     */
    public function getStudentCalendar(Request $request)
    {
        $validated = $request->validate([
            'month' => 'required'
        ]); 
    
        $month = $validated['month'];
        $response = $this->getStudentCalendars($month);
        // return $this->getDate(1704133800);
        $data = CalendarResourse::collection($response['classes']);

        if($data){
            $res = [
                "code" => 200,
                "message" => "Success",
                'data' => $data
            ];
        } else{
            $res = [
                "code" => 200,
                "message" => "Success",
                'data' => []
            ];
        }

        return $res;
        
    }
   
    /**
     * display listing of class updates
     */
    public function getClassUpdate()
    {
        $data = $this->getClassUpdates();
        // return $data['notifications'];
        foreach ($data['notifications'] as &$notification) {
            // $notification['notification_time'] = Carbon::createFromTimestamp($notification['notification_time'])->format('d.m.y H:i');
            $notification['notification_time'] = Carbon::createFromTimestamp($notification['notification_time'])->toIso8601String();
        }
         return $data;
    }

    /**
     * display listing of Announcements
     */
    public function getStudentAnnouncements(Request $request)
    {
        $data = $this->getAnnouncementsList($request);

        foreach ($data['announcements'] as &$announcement) {
            // Format created_at
            $announcement['created_at'] = Carbon::createFromTimestamp($announcement['created_at'])
            ->toIso8601String();
            // $announcement['created_at'] = Carbon::createFromTimestamp($notification['notification_time'])->toIso8601String();

    
            // Format updated_at
            $announcement['updated_at'] = Carbon::createFromTimestamp($announcement['updated_at'])
            ->toIso8601String();
        }
        return $data;
        
    }
    
    /**
     * this function will update status of annoucement when student read it
     */
    public function readStudentAnnouscement(Request $request)
    {   
        $validated = $request->validate([
            'institution_announcement_id' => 'required'
        ]);
        $annoucementId = $validated['institution_announcement_id'];
        $response = $this->updateStatus($annoucementId);
        return  $response;

    }

}
