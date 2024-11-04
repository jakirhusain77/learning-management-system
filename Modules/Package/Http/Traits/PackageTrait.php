<?php

namespace Modules\Package\Http\Traits;

// use AWS\CRT\HTTP\Request;
use Modules\Package\Jobs\PackageCSVDownload;
use Illuminate\Http\Request;
use Modules\Package\Entities\Package;
use Modules\Package\Exports\PackageExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Modules\Package\Jobs\PacckageCSVDownload;

    

trait PackageTrait
{
   
    private Excel $excel;

    public function __construct(
       
        Excel $excel
    ) {
       
        $this->excel = $excel;
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->packageRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->packageRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->packageRepo->allWithSearchCountWithPreviousPageCursor(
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
           
    public function activity($id): mixed
    {
        if (!$this->packageRepo->findById($id)) {
            return apiResponse([], 'Package Not Found', 'error', 404);
        }
        return $this->logOfPackage(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }
}
