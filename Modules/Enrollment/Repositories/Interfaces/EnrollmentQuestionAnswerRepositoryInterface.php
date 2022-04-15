<?php

namespace Modules\Enrollment\Repositories\Interfaces;

use Illuminate\Support\Collection;

interface EnrollmentQuestionAnswerRepositoryInterface
{
    /**
     * @param $studentId
     * @param $questionId
     * @param array $columns
     * @return Collection
     */
    public function specificStudentWithSpecificQuestion(
        $studentId,
        $questionId,
        array $columns
    ): Collection;
}
