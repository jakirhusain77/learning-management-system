<?php

namespace Modules\ReferralSystem\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\ReferralSystem\Http\Resources\ReferralSystemResource;
use Modules\ReferralSystem\Repositories\Interfaces\ReferralSystemInterfaceRepository;
use Modules\Student\Entities\Student;
use Illuminate\Support\Facades\Log;

class ReferralSystemController extends Controller
{

     public function __construct(
        private ReferralSystemInterfaceRepository $referralRepo,
    ) {
    }
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
        public function referralSystem(Request $request)
        {
            $data =  Student::query()
            ->searchAndFilterForReferral($request->all())
            ->get();
            return  ReferralSystemResource::collection($data);

            
        }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
        public function generalCode()
        {
            try {
            $student = Auth::user();
            $studentId = $student->id;
            $channelId = 1;
            $baseUrl = env('REFERRAL_BASE_URL');
            $response = Http::get($baseUrl."api/v1/plan/generalRefferalLink/$studentId/$channelId");
            $data = json_decode($response->getBody(), true); // or process the response as needed
            return response()->json(['data' => $data]);
            } catch (\Illuminate\Http\Client\RequestException $exception) {
                // Handle the exception
                $errorCode = $exception->getCode(); // HTTP error code
                $errorMessage = $exception->getMessage(); // Full error message
                return response()->json(['error' => $errorMessage], $errorCode);
            }
        }


    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function courseSpecific()
    { 
        try {
            $student = Auth::user();
            $studentId = $student->id;
            $courseType = request('courseType');
            $lsSaId = request('lsSaId');
            $channelId = 1;

            $baseUrl = env('REFERRAL_BASE_URL');
            $response = Http::get($baseUrl."api/v1/plan/getCourseBasedRefferallink?courseType=$courseType&lsSaId=$lsSaId&studentId=$studentId&channelId=$channelId");
                                            
            $data = json_decode($response->getBody(), true); // or process the response as needed
            return response()->json(['data' => $data]);
            } catch (\Illuminate\Http\Client\RequestException $exception) {
                // Handle the exception
                $errorCode = $exception->getCode(); // HTTP error code
                $errorMessage = $exception->getMessage(); // Full error message
                return response()->json(['error' => $errorMessage], $errorCode);
            }
   
    }


    public function courseInfo()
    {
        try {
            $student = Auth::user();
            $studentId = $student->id;
            $courseType = request('courseType');
            $channelId = 1;
            $baseUrl = env('REFERRAL_BASE_URL');
            
            $response = Http::get($baseUrl . "api/v1/plan/courseInfo?studentId=$studentId&channelId=$channelId&courseType=$courseType");
                                            
            $data = json_decode($response->getBody(), true); // or process the response as needed
            return response()->json(['data' => $data]);
        } catch (\Illuminate\Http\Client\RequestException $exception) {
            // Log the error
            Log::error('RequestException: ' . $exception->getMessage(), ['code' => $exception->getCode()]);

            // Handle the exception
            $errorCode = $exception->getCode(); // HTTP error code
            $errorMessage = $exception->getMessage(); // Full error message
            return response()->json(['error' => $errorMessage], $errorCode);
        }
    }


    public function studentEarningDetail()
    {
        try {
            
            $student = Auth::user();
            $studentId = $student->id;
            $channelId = 1;
            $baseUrl = env('REFERRAL_BASE_URL');
            $response = Http::get($baseUrl . "api/v1/referral-link/studentEarningDetails/channel/$channelId?studentId=$studentId");

            $data = json_decode($response->getBody(), true); // or process the response as needed
            return response()->json(['data' => $data]);
        } catch (\Illuminate\Http\Client\RequestException $exception) {
            // Log the error
            Log::error('RequestException: ' . $exception->getMessage(), ['code' => $exception->getCode()]);

            $errorCode = $exception->getCode(); // HTTP error code
            $errorMessage = $exception->getMessage(); // Full error message
            return response()->json(['error' => $errorMessage], $errorCode);
        }
    }


public function studentMailSend(Request $request)
{
    try {
        $referralId = $request->input('referralId');
        $baseUrl = env('REFERRAL_BASE_URL');

        // Define the data to be sent in raw format
        $rawData = [
            'emails' => $request->emails,
            // Add other key-value pairs as needed
        ];

        // Convert the data to JSON format
        $jsonData = json_encode($rawData);

        // Make the POST request with raw data
        $response = Http::post($baseUrl . "api/v1/referral-link/$referralId/send/mail", [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => $jsonData,
        ]);

        $data = $response->json(); // This assumes the response is in JSON format
        return response()->json(['data' => $data]);
    } catch (\Illuminate\Http\Client\RequestException $exception) {
        // Log the error
        Log::error('RequestException: ' . $exception->getMessage(), ['code' => $exception->getCode()]);

        $errorCode = $exception->getCode(); // HTTP error code
        $errorMessage = $exception->getMessage(); // Full error message
        return response()->json(['error' => $errorMessage], $errorCode);
    }
}


}
