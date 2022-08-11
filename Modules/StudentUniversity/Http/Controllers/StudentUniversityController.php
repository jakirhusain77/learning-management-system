<?php

namespace Modules\StudentUniversity\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\StudentUniversity\Repositories\Interfaces\StudentUniversityRepositoryInterface;
use Str;

class StudentUniversityController extends Controller
{
    public function __construct(
        private StudentUniversityRepositoryInterface $studentUniversityRepo
    ) {
    }

    /**
     *
     * @return JsonResponse
     */
    public function index(): mixed
    {
        $data['data'] = $this->studentUniversityRepo
            ->getAllStudentUniversity()
            ->pluck('answer')
            ->flatten()
            ->map(function ($answer) {
                $newAnswers = Str::replace(', ', ',', $answer);
                $array = explode(',', $newAnswers);
                foreach ($array as $data) {
                    return ['university' => Str::title(trim($data))];
                }
            })
            ->unique('university')
            ->values();
        $data['meta'] = [
            'total' => $this->studentUniversityRepo->searchUniversityCount()
        ];
        return response($data);
    }

    /**
     * @return JsonResponse
     */
    public function search(): JsonResponse
    {
        return $this->apiResponse(
            $this->studentUniversityRepo->searchStudentUniversity()
        );
    }
}
