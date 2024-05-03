<?php

namespace Modules\StudentBookACall\Http\Traits;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\StudentBookACall\Entities\Team;
use Modules\StudentBookACall\Jobs\TeamCsvExportJob;

trait TeamTrait
{
    public function export(Request $request): JsonResponse
    {
        // Get the currently authenticated user
        $user = Auth::user();

        // Dispatch the job to export team data for the authenticated user
        if ($user) {
            TeamCsvExportJob::dispatch($request->all(), $user);
        } else {
            return apiResponse('Unauthorized', '', 401);
        }

        // Return a response indicating that the export process has started
        return apiResponse('', 'Team CSV file exporting started');
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->teamRepository->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->teamRepository->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->teamRepository->allWithSearchCountWithPreviousPageCursor(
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
