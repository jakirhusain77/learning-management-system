<?php

namespace Modules\BookMaster\Http\Traits;

use App\Models\CourseBook;
use Modules\BookMaster\Entities\BookCourseMapping;

trait BookMasterTrait{
    public function create_book_master($request)
    {
        return $book_master = $this->bookMasterRepo->create([
            'name'              => $request['name'],
            'sku'               => $request['sku'],
            'is_send_able'      => $request['is_send_able'] ?? 1
        ]);
    }

    public function create_book_course_mapping($book_id, $course_id, $delivery_start_date)
    {
        return $book_master = $this->bookCourseMappingRepo->create([
            'book_id'               => $book_id,
            'course_id'             => $course_id,
            'delivery_start_date'   => $delivery_start_date
        ]);
    }

    public function deleteBookCourseMappingData($book_master_id)
    {
        $book_master = CourseBook::where('book_id', $book_master_id)->get();
        foreach($book_master as $master){
            $delete = $this->bookCourseMappingRepo->delete($master->id);
        }
    }

    /**
     * @param $rows
     * @return array
     */
    public function calculateRangeForCursor($rows): array
    {
        $totalRecordsCount = $this->bookMasterRepo->allWithSearchWithOutPaginationCount();
        if (request()?->has('cursor')) {
            $cursor = json_decode(base64_decode(request('cursor')));
            if (is_null($cursor)) {
                return abort(500, 'Cursor value tempered');
            }
            if ($cursor->_pointsToNextItems === true) {
                $totalBeforeCursor = $this->bookMasterRepo->allWithSearchCountWithNextPageCursor(
                    $cursor->id,
                    ['*']
                );
                return [
                    'from' => $totalBeforeCursor + 1,
                    'to' => min($totalRecordsCount, $rows + $totalBeforeCursor),
                    'total' => $totalRecordsCount
                ];
            }

            $totalAfterCursor = $this->bookMasterRepo->allWithSearchCountWithPreviousPageCursor(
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