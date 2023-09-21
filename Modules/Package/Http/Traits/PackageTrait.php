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
            // /**
            //  * @return JsonResponse
            //  */
            // public function export(): JsonResponse
            // {
            //     $filename = 'package-' . time() . request()?->user()->id . '.csv';

            //     $data['user_name'] = auth()->user()->full_name;
            //     $data['subject2'] = 'Package CSV Export file Download';
            //     $data['file_name'] = $filename;
            //     $data['path'] = Storage::disk('s3')->url("exports/tmp/nps/{$filename}");

            //     $this->excel
            //         ->queue(new PackageExport(), "exports/tmp/nps/{$filename}", 's3')
            //         ->chain([new PackageCSVDownload(request()?->user(), $data)]);

            //     return apiResponse('', 'Package Csv file exporting started');
            // }
    // public function export() 
    // {
    //     return Excel::download(new PackageExport, 'users.csv');
    // }
    
}
