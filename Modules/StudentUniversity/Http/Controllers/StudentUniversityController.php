<?php

namespace Modules\StudentUniversity\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\StudentUniversity\Repositories\Interfaces\StudentUniversityRepositoryInterface;

class StudentUniversityController extends Controller
{
    private StudentUniversityRepositoryInterface $studentUniversityRepo;
    public function __construct (StudentUniversityRepositoryInterface $studentUniversityRepo)
    {
        $this->studentUniversityRepo =$studentUniversityRepo;
    }

    /**
     * 
     * @return JsonResponse
     */
    public function index():JsonResponse
    {
        return $this->apiResponse($this->studentUniversityRepo->getAllStudentUniversity());
    }

     /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->studentUniversityRepo->searchStudentUniversity());
    }
    
}
