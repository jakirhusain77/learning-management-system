<?php

namespace Modules\BookMaster\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Traits\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\BookMaster\Entities\Book;
use Modules\BookMaster\Http\Requests\StoreBookMasterRequest;
use Modules\BookMaster\Http\Requests\UpdateBookMasterRequest;
use Modules\BookMaster\Http\Resources\BookMasterResource;
use Modules\BookMaster\Http\Traits\BookMasterTrait;
use Modules\BookMaster\Repositories\Interfaces\BookCourseMappingRepositoryInterface;
use Modules\BookMaster\Repositories\Interfaces\BookMasterRepositoryInterface;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\BookMaster\Jobs\BookMasterCSVDownloadStart;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Course\Entities\Course;
use Spatie\Activitylog\Models\Activity;

class BookMasterController extends Controller
{
    use BookMasterTrait;
    use ActivityLog;

    public function __construct(
        protected BookMasterRepositoryInterface $bookMasterRepo,
        protected BookCourseMappingRepositoryInterface $bookCourseMappingRepo
    ) {
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        $rows = 15;
        if (request()?->has('rows')) {
            $rows = (int) request('rows');
        }

        return BookMasterResource::collection(
            $this->bookMasterRepo->allWithSearch(['*'], ['courses'], $rows)
        )->additional([
            'meta' => [
                'total' => $this->bookMasterRepo->allWithTotalSearch(),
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
        $courseName = [];
        // $book_master = DB::transaction(function () use ($request) {
            $insert_book_master = $this->create_book_master($request);

            for ($i = 0; $i < count($request['course_id']); $i++) {
                $book_course_mapping = $this->create_book_course_mapping(
                    $insert_book_master->id,
                    $request['course_id'][$i]['value'],
                    $request['delivery_start_date'][$i]['value']
                );
                $courseName[] = $request['course_id'][$i]['value'];
            }
            $courseNames = Course::whereIn('id',$courseName)->pluck('course_name')->implode(', ');
        Activity::create([
            'log_name' => 'Book Master Added ',
            'description' => 'Book Master added successfully with Book Name: '.$request->name. ', SKU: '.$request->sku. ', Course Name: '.$courseNames,
            'subject_type' => Book::class,
            'event' =>  'Book Master is Updated ',
            'subject_id' => $insert_book_master->id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => $request->only('name', 'sku', 'is_send_able')
        ]);
        return $this->apiResponse(
            [
                'book_master' => BookMasterResource::make($insert_book_master->fresh())
            ],
            'Book Master Created Successfully',
            statusCode: 201
        );
    }

    /**
     * @param UpdateBookMasterRequest $request
     * @param Book $book
     * @return JsonResponse
     */
    public function update(
        UpdateBookMasterRequest $request,
        Book $book
    ): JsonResponse {
        $sku_check = Book::where('id', '!=', $book->id)->get();
        if (count($sku_check) > 0) {
            foreach ($sku_check as $value) {
                if ($value->sku == $request->sku) {
                    return $this->apiResponse(
                        data: [
                            'errors' => [
                                'sku' => ['The sku field must be unique']
                            ]
                        ],
                        message: 'The SKU field must be unique',
                        status: 'error',
                        statusCode: 422
                    );
                }
            }
        }

        $this->bookMasterRepo->update(
            $book->id,
            $request->only('name', 'sku', 'is_send_able')
        );

        // DELETE & RE ENTER THE COURSE FOR BOOK MASTER
        $this->deleteBookCourseMappingData($book->id);

        for ($i = 0; $i < count($request['course_id']); $i++) {
            $book_course_mapping = $this->create_book_course_mapping(
                $book->id,
                $request['course_id'][$i]['value'],
                $request['delivery_start_date'][$i]['value']
            );
            $courseName[] = $request['course_id'][$i]['value'];
        }
        $courseNames = Course::whereIn('id',$courseName)->pluck('course_name')->implode(', ');
        Activity::create([
            'log_name' => 'Book Master Updated',
            'description' => 'Book Master updated successfully with Book Name: '.$request->name. ', SKU: '.$request->sku. ', Course Name: '.$courseNames,
            'subject_type' => Book::class,
            'event' =>  'Book Master is Updated ',
            'subject_id' => $book->id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => $request->only('name', 'sku', 'is_send_able')
        ]);

        return $this->apiResponse(
            [
                'book_master' => BookMasterResource::make($book->fresh())
            ],
            'Book Master Updated Successfully'
        );
    }

    public function export(Request $request): JsonResponse
    {
        $data = Validator::make($request->all(), [
            'data' => ['nullable', 'array'],
        ])->validate();
        BookMasterCSVDownloadStart::dispatch(
            $request?->user(),
            $request?->all(),
            $data['data'] ?? []
        )->onQueue('default_medium');
        return apiResponse('', 'Book-master Csv file exporting started');
    }
}
