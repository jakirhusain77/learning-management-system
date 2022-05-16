<?php

namespace Modules\StudentDegree\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\StudentDegree\Repositories\Interfaces\StudentDegreeRepositoryInterface;

class StudentDegreeController extends Controller
{
    private StudentDegreeRepositoryInterface $studentDegreeRepo;

    public function __construct(StudentDegreeRepositoryInterface $studentDegreeRepo)
    {
        $this->studentDegreeRepo = $studentDegreeRepo;
    }

   /**
     * 
     * @return JsonResponse
     */
    public function index():JsonResponse
    {
        return $this->apiResponse($this->studentDegreeRepo->getAllStudentDegree());
    }

     /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->studentDegreeRepo->searchStudentDegree());
    }
}
