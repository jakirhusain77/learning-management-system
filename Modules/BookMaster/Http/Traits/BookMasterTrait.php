<?php

namespace Modules\BookMaster\Http\Traits;

use App\Models\CourseBook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Http\Resources\SearchBookResource;

trait BookMasterTrait
{
    /**
     * @param $request
     * @return Model
     */
    public function create_book_master($request): Model
    {
        return $this->bookMasterRepo->create([
            'name' => $request['name'],
            'sku' => $request['sku'],
            'is_send_able' => $request['is_send_able']
        ]);
    }

    public function create_book_course_mapping(
        $book_id,
        $course_id,
        $delivery_start_date
    ) {
        return $this->bookCourseMappingRepo->create([
            'book_id' => $book_id,
            'course_id' => $course_id,
            'delivery_start_date' => $delivery_start_date
        ]);
    }

    public function deleteBookCourseMappingData($book_master_id)
    {
        $book_master = CourseBook::where('book_id', $book_master_id)->get();
        foreach ($book_master as $master) {
            $this->bookCourseMappingRepo->delete($master->id);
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

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;

        $query = Book::query()
            ->select(['id', 'name', 'sku'])
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('name', 'LIKE', '%' . request('search') . '%')
                        ->orWhere('sku', 'LIKE', '%' . request('search') . '%');
                })
            );
        return SearchBookResource::collection(
            $query
                ->offset($offset)
                ->limit($limit)
                ->get()
        )->additional([
            'meta' => ['total' => $query->toBase()->getCountForPagination()]
        ]);
    }

    public function activity($id): mixed
    {
        if (!$this->bookMasterRepo->findById($id)) {
            return apiResponse([], 'Bookmaster Not Found', 'error', 404);
        }
        return $this->logOfBookmaster(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }
}
