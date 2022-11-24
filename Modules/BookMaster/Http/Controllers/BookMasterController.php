<?php

namespace Modules\BookMaster\Http\Controllers;

use App\Http\Controllers\Controller;
use DB;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Entities\BookMaster;
use Modules\BookMaster\Http\Requests\StoreBookMasterRequest;
use Modules\BookMaster\Http\Requests\UpdateBookMasterRequest;
use Modules\BookMaster\Http\Resources\BookMasterResource;
use Modules\BookMaster\Http\Traits\BookMasterTrait;
use Modules\BookMaster\Repositories\Interfaces\BookCourseMappingRepositoryInterface;
use Modules\BookMaster\Repositories\Interfaces\BookMasterRepositoryInterface;

class BookMasterController extends Controller
{
    use BookMasterTrait;

    public function __construct(
        private BookMasterRepositoryInterface $bookMasterRepo,
        private BookCourseMappingRepositoryInterface $bookCourseMappingRepo
    )
    {}

    /**
     * @return mixed
     */
    public function index(): mixed
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return BookMasterResource::collection(
            $this->bookMasterRepo->allWithSearch(
                ['*'],
                [
                    'courses'
                ],
                $rows
            )
        )->additional([
            'meta' => [
                'total' => $this->bookMasterRepo->allWithTotalSearch(),
                // 'active' => $this->enrollmentRepo->allWithActiveSearch(),
                // 'deactive' => $this->enrollmentRepo->allWithDeactiveSearch(),
                'range' => $this->calculateRangeForCursor($rows)
            ]
        ]);
    }
    /**
     * @param StoreBookMasterRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreBookMasterRequest $request): mixed
    {
        $book_master = DB::transaction(function() use($request){
            $insert_book_master = $this->create_book_master($request);

            for($i=0;$i<count($request['course_id']);$i++){
                $book_course_mapping = $this->create_book_course_mapping($insert_book_master->id, $request['course_id'][$i]["value"], $request['delivery_start_date'][$i]["value"]);
            }

            return $insert_book_master;
        });

        return $this->apiResponse(
            [
                'book_master' => BookMasterResource::make(
                    $book_master->fresh()
                )
            ],
            'Book Master Created Successfully',
            statusCode: 201
        );
    }

    /**
     * @param StoreBookMasterRequest $request
     * @param BookMaster $enrollment
     * @return JsonResponse
     */
    public function update(
        UpdateBookMasterRequest $request,
        Book $book_master
    ): mixed {
        $sku_check = Book::where('id', '!=', $book_master->id)->get();
        if(count($sku_check)>0){
            foreach($sku_check as $value){
                if($value->sku == $request->sku){
                    return $this->apiResponse(
                        status: 'error',
                        message: 'The SKU field must be unique',
                        data: [
                            'errors' => [
                                'sku' => [
                                    'The sku field must be unique'
                                ]
                            ]
                        ],
                        statusCode: 422
                    );
                }
            }
        }

        $this->bookMasterRepo->update(
            $book_master->id,
            $request->only('name', 'sku', 'is_send_able')
        );

        // DELETE & RE ENTER THE COURSE FOR BOOK MASTER
        $delete = $this->deleteBookCourseMappingData($book_master->id);

        for($i=0;$i<count($request['course_id']);$i++){
            $book_course_mapping = $this->create_book_course_mapping($book_master->id, $request['course_id'][$i]["value"], $request['delivery_start_date'][$i]["value"]);
        }

        return $this->apiResponse(
            [
                'book_master' => BookMasterResource::make(
                    $book_master->fresh()
                )
            ],
            'Book Master Created Successfully',
            statusCode: 201
        );
    }
}
