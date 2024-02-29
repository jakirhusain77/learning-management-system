<?php

namespace Modules\StudentDashboard\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\StudentDashboard\Http\Traits\StudentLmsTrait;
use Modules\StudentDashboard\Http\Resources\CalendarResourse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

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
            'month' => 'required',
            'email' =>'required'
        ]); 
    
        $month = $validated['month'];
        $email = $validated['email'];

        $apiBaseUrl = "https://class-scheduling-system-api.lawsikho.dev/api/v1/student/list/allclasses";

        $apiUrl = $apiBaseUrl . "?email=" . urlencode($email) . "&month=" . urlencode($month);

         $response = Http::get($apiUrl);
         return $response->json();
        // $response = $this->getStudentCalendars($month,$email);
      
        // $data = CalendarResourse::collection($response['classes']);
        // // return $data;
        // if($data->isEmpty()){
        //     $res = [
        //         "code" => 200,
        //         "message" => "No Classes found",
        //         'data' => []
        //     ];
        // } else{
        //     $res = [
        //         "code" => 200,
        //         "message" => "Success",
        //         'data' => $data
        //     ];
        // }

        // return $res;
        
    }
   
    /**
     * display listing of class updates
     */
    public function getClassUpdate()
    {
        $data = $this->getClassUpdates();
        // return $data;
        // return $data['notifications'];
        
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
