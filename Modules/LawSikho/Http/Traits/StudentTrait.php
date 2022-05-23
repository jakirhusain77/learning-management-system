<?php

namespace Modules\Lawsikho\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\Enrollment\Entities\EnrollmentQuestion;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Student\Entities\Student;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoQuestion;
use Modules\StudentProfile\Entities\KnowAboutLawsikhoStudentAnswer;
use Modules\StudentProfile\Repositories\Interfaces\StudentProfileRepositoryInterface;
use Throwable;

trait StudentTrait
{
    private StudentProfileRepositoryInterface $studentProfileRepo;

    public function __construct(
        StudentProfileRepositoryInterface $studentProfileRepo
    ) {
        $this->studentProfileRepo = $studentProfileRepo;
    }

    /**
     * Display a listing of the resource.
     * @param $rating
     * @return mixed
     */
    public function getQuestionAnswer($answers)
    {
        $questions = $answers->map(function($ans){
            $q = EnrollmentQuestion::where('id', $ans->question_id)->first();

            return [
                'question' => $q->question,
                'answer'    => $ans->answer
            ];
        });
        return $questions;
    }

}
