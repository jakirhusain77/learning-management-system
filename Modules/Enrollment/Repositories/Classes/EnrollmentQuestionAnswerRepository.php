<?php

namespace Modules\Enrollment\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\EnrollmentQuestionAnswer;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentQuestionAnswerRepositoryInterface;

class EnrollmentQuestionAnswerRepository extends BaseRepository implements
    EnrollmentQuestionAnswerRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param EnrollmentQuestionAnswer` $model
     */
    public function __construct(EnrollmentQuestionAnswer $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $studentId
     * @param $questionId
     * @param string[] $columns
     * @return Collection
     */
    public function specificStudentWithSpecificQuestion(
        $studentId,
        $questionId,
        $columns = ['is_other', 'answer']
    ): Collection {
        return $this->model
            ::query()
            ->where('student_id', $studentId)
            ->where('question_id', $questionId)
            ->get($columns);
    }
}
