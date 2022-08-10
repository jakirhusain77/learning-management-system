<?php

namespace Modules\StudentDegree\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\StudentDegree\Repositories\Interfaces\StudentDegreeRepositoryInterface;
use Str;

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
        return apiResponse(
            $this->studentDegreeRepo
                ->getAllStudentDegree()
                ->pluck('answer')
                ->flatten()
                ->map(function ($answer) {
                    $newAnswers = Str::replace(', ', ',', $answer);
                    $array = explode(',', $newAnswers);
                    foreach ($array as $data) {
                        return ['Degree' => Str::title(trim($data))];
                    }
                })
                ->unique('Degree')
                ->values()
        );
    }

     /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse($this->studentDegreeRepo->searchStudentDegree());
    }
}
