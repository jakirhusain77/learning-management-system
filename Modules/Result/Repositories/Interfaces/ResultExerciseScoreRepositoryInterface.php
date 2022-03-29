<?php

namespace Modules\Result\Repositories\Interfaces;

interface ResultExerciseScoreRepositoryInterface
{
    /**
     * @param int $result_id
     * @param int $serial_number
     * @param int $obtain_marks
     * @return int
     */
    public function updateScore(
        int $result_id,
        int $serial_number,
        int $obtain_marks
    ): int;
}
