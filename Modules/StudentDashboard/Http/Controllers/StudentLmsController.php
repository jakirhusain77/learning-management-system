<?php

namespace Modules\StudentDashboard\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentDashboard\Http\Traits\StudentLmsTrait;
use Modules\StudentDashboard\Http\Resources\CalendarResourse;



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
        return $data;
    }

    /**
     * display listing of Announcements
     */
    public function getStudentAnnouncements(Request $request)
    {
        $data = $this->getAnnouncementsList($request);
        return $data;
        
    }

}
