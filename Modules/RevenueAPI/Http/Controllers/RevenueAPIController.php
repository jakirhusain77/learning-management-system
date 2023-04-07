<?php

namespace Modules\RevenueAPI\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Modules\Student\Entities\Student;

class RevenueAPIController extends Controller
{
    public function get_student_details(Request $request)
    {
        if($request->has('email')){
            $student = Student::where('email', $request->email)->first();
            if($student){
                $data = [
                    'name' => $student->full_name,
                    'phone' => $student->phone,
                ];
                return $this->apiResponse(
                    $data,
                    'success',
                    statusCode: 200
                );
            }
            return $this->apiResponse(
                'Email doesn\'t exist in assignment portal',
                'success',
                statusCode: 422
            );
        }
        return $this->apiResponse(
            'Please enter the email address',
            'error',
            'error',
            statusCode: 422
        );
    }
}
