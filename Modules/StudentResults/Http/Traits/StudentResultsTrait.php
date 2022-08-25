<?php

namespace Modules\StudentResults\Http\Traits;

trait StudentResultsTrait{
	/**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows, $enrollment_id): array
    {
        $totalRecordsCount = $this->studentResultRepo->allWithSearchWithOutPaginationCount($enrollment_id);
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->studentResultRepo->allWithSearchCountWithNextPageCursor(
                	$enrollment_id,
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->studentResultRepo->allWithSearchCountWithPreviousPageCursor(
            	$enrollment_id,
                $cursor->id,
                ['*']
            );
            return [
                'from' => $totalRecordsCount - ($rows + $totalAfterCursor - 1),
                'to' => $totalRecordsCount - $totalAfterCursor,
                'total' => $totalRecordsCount
            ];
        }
        return [
            'from' => 1,
            'to' => min($totalRecordsCount, $rows),
            'total' => $totalRecordsCount
        ];
    }
}