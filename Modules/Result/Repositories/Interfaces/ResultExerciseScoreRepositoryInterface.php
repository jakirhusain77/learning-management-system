<?php

namespace Modules\Result\Repositories\Interfaces;

interface ResultExerciseScoreRepositoryInterface
{
    /**
     * @param int $result_id
     * @param int $serial_number
     * @param int|null $obtain_marks
     * @return int
     */
    public function updateScore(
        int $result_id,
        int $serial_number,
        float|null $obtain_marks
    ): int;
}
