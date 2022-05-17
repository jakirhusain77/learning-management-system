<?php

namespace Modules\StudentProfile\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Modules\StudentProfile\Http\Traits\StudentProfileTrait;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Http\Resources\StudentProfileResource;

class StudentProfileController extends Controller
{
    use StudentProfileTrait;

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return StudentProfileResource::collection(
            $this->studentProfileRepo->getStudentData()
        );
    }
}
