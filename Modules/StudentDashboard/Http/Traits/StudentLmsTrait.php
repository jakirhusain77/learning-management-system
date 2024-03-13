<?php

namespace Modules\StudentDashboard\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\StudentDashboard\Http\Resources\CourseForAssignmentSubmissionResource;
use Modules\StudentDashboard\Http\Resources\LatestAssignmentResource;
use Modules\StudentDashboard\Repositories\Interfaces\StudentDashboardRepositoryInterface;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Http\Resources\NPSSurveyResource;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonMapinRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormReasonRepositoryInterface;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;
use Modules\StudentDashboard\Http\Resources\DropDownCourseResourse;
use Modules\StudentDashboard\Http\Resources\LatestThreeClassResourse;
use Modules\StudentDashboard\Http\Resources\PackageCourseCountResource;
use Modules\StudentDashboard\Http\Resources\TopperListResource;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Modules\StudentAssignment\Http\Requests\StoreNPSRequest;
use Modules\StudentDashboard\Http\Resources\TodaysClassResourse;
use Modules\StudentMyCourses\Http\Resources\AssignmentsDetailsResource;
use Illuminate\Http\Request;
use Exception;
use GuzzleHttp\Exception\ClientException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;

trait StudentLmsTrait
{
    private StudentDashboardRepositoryInterface $studentDashboardRepo;
    private EnrollmentRepositoryInterface $enrollmentRepo;
    private NPSFormRepositoryInterface $NPSFormRepo;
    private NPSFormReasonRepositoryInterface $NPSFormReasonRepo;
    private NPSFormReasonMapinRepositoryInterface $NPSFormReasonMappingRepo;

   

   public function getStudentCalendars($month)
    {
        try{       
            $apiUrl = config('app.edmingle_api_endpoint').'user/schedule/month';
            $apiKey = config('app.edmingle_api_key') ?? '3852d91791d0dddbd1f963b8581c9d19';
            $orgId = config('app.edmingle_api_orgid') ?? 792;
            $userId = auth()->user()->lms_id; 
                    
            $response = Http::get($apiUrl, [
                'apikey' => $apiKey,
                'ORGID' => $orgId,
                'month' => $month,
                'user_id' => $userId,
            ]);
        
            // Get the JSON-decoded response body
            $data = $response->json();
            \Log::info($data);
            return $data;
        
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
        
    }

    public function getClassUpdates()
    {
        $user = auth()->user();
        $lmsId = $user->lms_id;

        if ($lmsId === null) {
            return response()->json([
                'message' => 'Student does not have LMS ID',
                'code' => 200
            ]);
        }

        try {
            $response = Http::withHeaders([
                'apikey' => config('app.edmingle_api_key', '3852d91791d0dddbd1f963b8581c9d19'),
                'ORGID' => config('app.edmingle_api_orgid', 792),
            ])->get(config('app.edmingle_api_endpoint') . "admin/student/pushnotifications/{$lmsId}");

            if ($response->successful()) {
                $data = $response->json();
                foreach ($data['notifications'] as &$notification) {
                    $notification['notification_time'] = Carbon::createFromTimestamp($notification['notification_time'])->toIso8601String();
                }
                return $data;  
            } else {
                \Log::error("Error {$response->status()}: {$response->body()}");
                return $response;
            }
        } catch (\Exception $e) {
            \Log::error($e->getMessage());
            return response()->json(['error' => 'An error occurred while processing the request'], 500);
        }
    }

    

    public function getAnnouncementsList(Request $request)
    {
        $user = auth()->user();
        $lmsId = $user->lms_id;

        if ($lmsId === null) {
            return response()->json([
                'message' => 'Student does not have LMS ID',
                'code' => 200
            ]);
        }
            try{
            $page = $request->has('page') ? $request['page'] : 1;
            $perPage = $request->has('perPage') ? $request['perPage'] : 10;
            // return $this->searchAndFilter($request);
            $response = Http::withHeaders([
                'apikey' => config('app.edmingle_api_key') ?? '3852d91791d0dddbd1f963b8581c9d19',
                'ORGID' => config('app.edmingle_api_orgid') ?? 792,
            ])->get(config('app.edmingle_api_endpoint')."admin/student/announcement/{$lmsId}", [
                'page' => $page,
                'per_page' => $perPage,
                // $this->searchAndFilter($request),
                ] + $this->searchAndFilter($request));

            if ($response->successful()) {
                $data = $response->json();
                foreach ($data['announcements'] as &$announcement) {
                    // Format created_at
                    $announcement['created_at'] = Carbon::createFromTimestamp($announcement['created_at'])
                    ->toIso8601String();
                    // $announcement['created_at'] = Carbon::createFromTimestamp($notification['notification_time'])->toIso8601String();
        
            
                    // Format updated_at
                    $announcement['updated_at'] = Carbon::createFromTimestamp($announcement['updated_at'])
                    ->toIso8601String();
                }
                return  $data; 
            } else {
                 $this->generateEdmingleStudentToken();
                // Handle the case where the request was not successful
                $errorCode = $response->status();
                $errorMessage = $response->body();
                // Handle the error as per your requirements
               
            }
        } catch (\Exception $e) {
             $this->generateEdmingleStudentToken();
            return response()->json(['error' => $e->getMessage()], 500);
        }
        
    }


    public function searchAndFilter(Request $request)
    {
        $params = [];

        if ($request->has('bundle_ids')) {
            $params['bundle_ids'] = $request['bundle_ids'];
        }

        if ($request->has('search')) {
            $params['search'] = $request['search'];
        }

        if ($request->has('read_unread')) {
            $params['read_unread'] = $request['read_unread'];
        }

        if ($request->has('urgency')) {
            $params['urgency'] = $request['urgency'];
        }

        if ($request->has('start') && $request->has('end')) {
            $params['start'] = $request['start'];
            $params['end'] = $request['end'];
        }

        if ($request->has('cf_filter')) {
            $cfFilter = json_decode($request['cf_filter'], true);
    
            // Encode cf_filter as a URL-encoded JSON string
            $params['cf_filter'] = urlencode(json_encode($cfFilter));
        }


        // if ($request->has('cf_filter')) {
        //     $cfFilter = json_decode($request['cf_filter'], true);
    
        //     foreach ($cfFilter as $filter) {
        //         foreach ($filter as $key => $values) {
        //             foreach ($values as $value) {
        //                 // Add the filter values to the parameters array
        //                 $params[$key][] = $value;
        //             }
        //         }
        //     }
        // }

        return $params;
    }



    public function getTodayClass()
    {
        $todayTimestamp = now()->startOfDay()->timestamp;
        $data = $this->getStudentCalendars(now()->format('m-Y'));
        
        $todayClassData = collect($data['classes'])
            ->filter(function ($row) use ($todayTimestamp) {
                return $row[1] == $todayTimestamp;
            })
            ->values() // Reindex the array keys
            ->toArray();
            
            //gerante Student Edmingle token
            $this->generateEdmingleStudentToken();

        $response =  TodaysClassResourse::collection($todayClassData);


        if($response->isEmpty()){
            $res = [
                "code" => 200,
                "message" => "No Class found for today",
                'data' => []
            ];
        } else{
            $data = $response->map(function ($item) {
                return (object) $item;
            });
        
            $res = [
                "code" => 200,
                "message" => "Success",
                'data' => $data
            ];
        }

        return $res;    
    }

    public function getDates($timeStamp)
    {
        $carbonDate = Carbon::createFromTimestamp($timeStamp);
         return $carbonDate->format('Y-m-d'); 
    }

    public function getDate($timeStamp)
    {
        $carbonDate = Carbon::createFromTimestamp($timeStamp);
        return $carbonDate->toIso8601String();
    }

    public function getTime($minutes)
    {
        $hours = floor($minutes / 60);
        $remainingMinutes = $minutes - ($hours * 60);

        $time = Carbon::createFromTime($hours, $remainingMinutes);

        return $time->format('H:i'); 
    }

    public function updateStatus($annoucementId)
    {
        $response = Http::withHeaders([
            'apikey' => 'c4f23d4c1164b4749d18d4e62929e5f1',
            'orgid' => '792',
            'Content-Type' => 'text/plain',
        ])
        ->post('https://lawsikho-api.edmingle.com/nuSource/api/v1/user/announcement/'.$annoucementId.'/status', [
            'institution_announcement_id' => $annoucementId ,
        ]);

        return $response->json();

    }

    public function joinClass(Request $request)
    {
        $studentId = Auth::user()->id;
        
        $classId = $request->input('class_id');
        $apikey = Student::where('id', $studentId)->value('edmingle_api_key');

        $url = 'https://lawsikho-api.edmingle.com/nuSource/api/v1/liveclass/join/' . $classId;

        $client = new Client();

        try {
            // Make POST request to the URL
            $response = $client->post($url, [
                'headers' => [
                    'apikey' => $apikey,
                    'ORGID' => config('app.edmingle_api_orgid') ?? 792,
                ]
            ]);

            $responseData = $response->getBody()->getContents();
            $responseArray = json_decode($responseData, true);

            \Log::info($responseData);

            if ($response->getStatusCode() === 200) {
                return response()->json([
                    'success' => true,
                    'data' => $responseArray
                ]);
            } else {
                $this->generateEdmingleStudentToken();
                
                return response()->json([
                    'status' => $response->getStatusCode(), // Return actual status code
                    'message' => 'Error occurred while joining the class. Please try again.',
                ], $response->getStatusCode());
            }
        } catch (\Exception $e) {
             $this->generateEdmingleStudentToken();
            \Log::error($e->getMessage());

            return response()->json([
                'status' => 422,
                'message' => $e->getMessage(),
                ], 422);
        }
    }

    
    public function readAnnouncement(Request $request)
    {
       
        try {
            if (!Auth::check()) {
                throw new \Exception('User is not authenticated.');
            }

            $lmsId =  Auth::user()->lms_id;

            if ($lmsId === null) {
                return response()->json([
                'message' => 'Student does not have LMS ID',
                'code' => 200
                ]);
            }
    
            $url = 'https://lawsikho-api.edmingle.com/nuSource/api/v1/admin/student/announcement/'.$lmsId;
           
            $client = new Client();
            $apikey = env('EDMINGLE_API_KEY');
            // Prepare data as a JSON string
            $jsonData = json_encode(['institution_announcement_id' => $request->institution_announcement_id]);
            $page = $request->has('page') ? $request['page'] : 1;
            $perPage = $request->has('perPage') ? $request['perPage'] : 10;
            $response = $client->post($url, [
                'headers' => [
                    'apikey' => config('app.edmingle_api_key') ?? '3852d91791d0dddbd1f963b8581c9d19',
                    'ORGID' => config('app.edmingle_api_orgid') ?? 792,
                ],
                'form_params' => [
                    'JSONString' => $jsonData,
                    'page' => $page, 
                    'per_page'=>$perPage
                ]
               
            ]);

            if ($response->getStatusCode() === 200) {
                // Parse the response body
                $data = $response->getBody()->getContents();
                $responseData = json_decode($data, true);

                return response()->json([
                    'success' => true,
                    'data' => $responseData
                ]);
            } else {
                throw new \Exception('Failed to fetch announcement data. Status code: '.$response->getStatusCode());
            }
        } catch (\Exception $e) {
            // Log the error message
            \Log::error("Error fetching announcement data: " . $e->getMessage());
            
            // Return error response
            return response()->json([
                'status' => 422,
                'message' => 'Error fetching announcement data: ' . $e->getMessage()
                ], 422);
        }
    }


    public function getUnreadCount()
    {
        $response = Http::withHeaders([
            'apikey' => 'c4f23d4c1164b4749d18d4e62929e5f1',
            'orgid' => '792',
        ])
        ->get('https://lawsikho-api.edmingle.com/nuSource/api/v1/institution/user/unread/count');
    
        return $response->json();
    }

     protected function generateEdmingleStudentToken()
    {
        $student = Auth::user();

        // Define the payload data
        $payload = [
            'iss' => 'LMS Law Sikho',
            'iat' => time(),
            'exp' => time() + (60 * 60),
            'first_name' => $student ? $student->full_name : '',
            'last_name' => '',
            'email' => $student ? $student->email : '',
        ];

        // Generate the token
        $token = JWT::encode($payload, env('LMS_SECRET'), 'HS256');

        // URL with JWT parameter
        $url = "https://lawsikho-api.edmingle.com/nuSource/api/v1/sso?jwt=" . $token;

        // Create Guzzle HTTP client instance
        $client = new Client();

        try {
            // Make GET request to the URL
            $response = $client->request('GET', $url);

            // Get response body
            $responseData = $response->getBody()->getContents();
            \Log::info($responseData);

            // Parse JSON response
            $data = json_decode($responseData, true);

            // Check if the API response contains an error message
            if (isset($data['error'])) {
                \Log::error("API error: " . $data['error']['message']);
                // Handle the error gracefully
                // For example, you can log the error and return a failure response
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating API key: ' . $data['error']['message']
                ]);
            }
            // Extract relevant information
            $apiKey = $data['user']['apikey'];
            $expiresAt = $data['user']['expires_at'];

            // Update database records
            $student->update([
                'edmingle_api_key' => $apiKey,
                'edmingle_expire_at' => $expiresAt,
            ]);

            \Log::info('API key and expiration date updated successfully.');

            // Return the updated user
            return $student;
        } catch (\Exception $e) {
            \Log::error($e->getMessage()); // Log any exceptions
            // Handle any exceptions
            return response()->json([
                'success' => false,
                'message' => 'Error updating API key: ' . $e->getMessage()
            ]);
        }
    }


    public function checkEdmingleStudentToken()
    {
        $student = Auth::user();   
        
        if (empty($student->edmingle_expire_at) || ($student->edmingle_expire_at < (time() * 1000))) {
            return $this->generateEdmingleStudentToken();
        }
       
    }

    public function InternalCurlGetRquest()
    {
       $url = 'https://meeting.lawsikho.in/api/trpc/public/slots.getSchedule?input=%7B%22json%22%3A%7B%22isTeamEvent%22%3Afalse%2C%22usernameList%22%3A%5B%22suvankar%22%5D%2C%22eventTypeSlug%22%3A%2230min%22%2C%22startTime%22%3A%222024-02-29T18%3A30%3A00.000Z%22%2C%22endTime%22%3A%222024-03-31T18%3A29%3A59.999Z%22%2C%22timeZone%22%3A%22Asia%2FCalcutta%22%2C%22duration%22%3Anull%2C%22rescheduleUid%22%3Anull%2C%22orgSlug%22%3Anull%7D%2C%22meta%22%3A%7B%22values%22%3A%7B%22duration%22%3A%5B%22undefined%22%5D%2C%22orgSlug%22%3A%5B%22undefined%22%5D%7D%7D%7D';
        $client = new Client();

        try {
            // Make POST request to the URL
            $response = $client->get($url);

            $responseData = $response->getBody()->getContents();
            $responseArray = json_decode($responseData, true);

            \Log::info($responseData);

            if ($response->getStatusCode() === 200) {
                return response()->json([
                    'success' => true,
                    'data' => $responseArray
                ]);
            } else {
                
                return response()->json([
                    'status' => $response->getStatusCode(), // Return actual status code
                    'message' => 'Error occurred while Fetching the data. Please try again.',
                ], $response->getStatusCode());
            }
        } catch (\Exception $e) {
            \Log::error($e->getMessage());

            return response()->json([
                'status' => 422,
                'message' => $e->getMessage(),
                ], 422);
        }
    }

    public function InternalCurlPostRquest(Request $request)
    {
       $url = 'https://meeting.lawsikho.in/api/trpc/public/slots.getSchedule?input=%7B%22json%22%3A%7B%22isTeamEvent%22%3Afalse%2C%22usernameList%22%3A%5B%22suvankar%22%5D%2C%22eventTypeSlug%22%3A%2230min%22%2C%22startTime%22%3A%222024-02-29T18%3A30%3A00.000Z%22%2C%22endTime%22%3A%222024-03-31T18%3A29%3A59.999Z%22%2C%22timeZone%22%3A%22Asia%2FCalcutta%22%2C%22duration%22%3Anull%2C%22rescheduleUid%22%3Anull%2C%22orgSlug%22%3Anull%7D%2C%22meta%22%3A%7B%22values%22%3A%7B%22duration%22%3A%5B%22undefined%22%5D%2C%22orgSlug%22%3A%5B%22undefined%22%5D%7D%7D%7D';
        $client = new Client();

        try {
            // Make POST request to the URL
            $response = $client->get($url);

            $responseData = $response->getBody()->getContents();
            $responseArray = json_decode($responseData, true);

            \Log::info($responseData);

            if ($response->getStatusCode() === 200) {
                return response()->json([
                    'success' => true,
                    'data' => $responseArray
                ]);
            } else {
                
                return response()->json([
                    'status' => $response->getStatusCode(), // Return actual status code
                    'message' => 'Error occurred while Fetching the data. Please try again.',
                ], $response->getStatusCode());
            }
        } catch (\Exception $e) {
            \Log::error($e->getMessage());

            return response()->json([
                'status' => 422,
                'message' => $e->getMessage(),
                ], 422);
        }
    }
    
}
