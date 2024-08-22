<?php

namespace Modules\BookDeliveryLog\Http\Traits;

use Illuminate\Http\JsonResponse;
use Modules\BookDeliveryLog\Jobs\BookDeliveryLogCsvDownload;

trait BookDeliveryLogTrait{
    /**
     * @return JsonResponse
     */
    public function export(): mixed
    {
        $request = request();

        BookDeliveryLogCsvDownload::dispatch($request?->user(), $request?->all())->onQueue('default_medium');

        return apiResponse('', 'Book Delivery Log CSV file exporting started');
    }
    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->bookDeliveryLogRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->bookDeliveryLogRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->bookDeliveryLogRepo->allWithSearchCountWithPreviousPageCursor(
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
