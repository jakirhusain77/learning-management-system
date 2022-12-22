<?php

namespace Modules\Result\Repositories\Classes;

use App\Repositories\RepositoryClasses\BaseRepository;
use Modules\Result\Entities\ResultExerciseScore;
use Modules\Result\Repositories\Interfaces\ResultExerciseScoreRepositoryInterface;

class ResultExerciseScoreRepository extends BaseRepository implements
    ResultExerciseScoreRepositoryInterface
{
    /**
     * UserRepository constructor.
     *
     * @param ResultExerciseScore $model
     */
    public function __construct(ResultExerciseScore $model)
    {
        parent::__construct($model);
    }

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
    ): int {
        return $this->model
            ->query()
            ->where('result_id', '=', $result_id)
            ->where('serial_number', '=', $serial_number)
            ->update(['obtain_marks' => $obtain_marks]);
    }
}
