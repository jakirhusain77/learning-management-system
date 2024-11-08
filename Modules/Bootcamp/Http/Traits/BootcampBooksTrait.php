<?php

namespace Modules\Bootcamp\Http\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Modules\Bootcamp\Entities\Bootcamp;
use Modules\Bootcamp\Entities\BootcampBook;
use Modules\Bootcamp\Http\Resources\SearchBootcampResource;
use Modules\Enrollment\Entities\Enrollment;
use Spatie\Activitylog\Models\Activity;

trait BootcampBooksTrait
{


    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function storeBootcampBooks(Request $request): JsonResponse
    {
        $requiredWithBooks = 'required_with:books';
        $validated = $request->validate([
            'bootcamp_id' => ['required', 'exists:bootcamps,id', 'integer'],
            'books' => ['required', 'array'],
            'books.*.id' => [
                $requiredWithBooks,
                'integer',
                'exists:books,id'
            ],
            'books.*.delivery_start_date' => [
                $requiredWithBooks,
                'date',
                'date_format:Y-m-d'
            ]
        ]);

        DB::transaction(static function () use ($validated) {
            foreach ($validated['books'] as $item) {
                BootcampBook::query()->create([
                    'book_id' => $item['id'],
                    'bootcamp_id' => $validated['bootcamp_id'],
                    'delivery_start_date' => $item['delivery_start_date']
                ]);
                $bookname[] = DB::table('books')->where('id',$item['id'])->pluck('name')->implode(', ');
            }
       
        Activity::create([
            'log_name' => 'Bootcamp Book Added',
            'description' => 'Bootcamp Book added successfully with book name '.implode (', ',$bookname),
            'subject_type' => BootcampBook::class,
            'event' =>  'Bootcamp Book is Stored ',
            'subject_id' => $validated['bootcamp_id'],
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => null
        ]);
    });
        return apiResponse('', 'Books added to the bootcamp', statusCode: 201);
    }

    /**
     * @param Request $request
     * @param Bootcamp $bootcamp
     * @return JsonResponse
     */
    public function updateBootcampBooks(
        Request $request,
        Bootcamp $bootcamp
    ): JsonResponse {
        $requiredWithBooks = 'required_with:books';

        $validated = $request->validate([
            'books' => ['required', 'array'],
            'books.*.id' => [
                $requiredWithBooks,
                'integer',
                'exists:books,id'
            ],
            'books.*.delivery_start_date' => [
                $requiredWithBooks,
                'date',
                'date_format:Y-m-d'
            ]
        ]);

        // Delete all the previous associated

        $bootcamp->booksMapping()->delete();

        // create the association
        DB::transaction(static function () use ($bootcamp, $validated) {
            foreach ($validated['books'] as $item) {
                BootcampBook::query()->create([
                    'book_id' => $item['id'],
                    'bootcamp_id' => $bootcamp->id,
                    'delivery_start_date' => $item['delivery_start_date']
                ]);
            
        
        $bookname[] = DB::table('books')->where('id',$item['id'])->pluck('name')->implode(', ');
            }
        Activity::create([
            'log_name' => 'Bootcamp Book Updated',
            'description' => 'Bootcamp Book Updated successfully with book name '. implode(', ',$bookname),
            'subject_type' => BootcampBook::class,
            'event' =>  'Bootcamp Book is Updated ',
            'subject_id' => $bootcamp->id,
            'causer_type' => null,
            'causer_id' =>  auth()->user()->id,
            'properties' => null
        ]);
    });
        return apiResponse('', 'Bootcamp book updated successfully');
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;

        $query = Bootcamp::query()
            ->select(['id', 'name'])
            ->whereDoesntHave('books')
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            );
        return SearchBootcampResource::collection(
            $query
                ->offset($offset)
                ->limit($limit)
                ->get()
        )->additional([
            'meta' => ['total' => $query->toBase()->getCountForPagination()]
        ]);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function all_bootcamps(): AnonymousResourceCollection
    {
        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;

        $query = Bootcamp::query()
            ->select(['id', 'name'])
            // ->whereDoesntHave('books')
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            );
        return SearchBootcampResource::collection(
            $query
                ->offset($offset)
                ->limit($limit)
                ->get()
        )->additional([
            'meta' => ['total' => $query->toBase()->getCountForPagination()]
        ]);
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function student_specific_bootcamps(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'student_id' => ['required']
        ],
        [
            'student_id.required' => 'Student ID is Required'
        ]);

        $offset = request('offset') ?? 0;
        $limit = request('limit') ?? 10;

        $query = Bootcamp::query()
            ->select(['id', 'name'])
            ->whereHas('enrollments')
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where('id', 'LIKE', '%' . request('search') . '%')
                        ->orWhere(
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('student_id')),
                fn(Builder $builder) => $builder->where(function ($query){
                    $query->whereRelation(
                        'enrollments',
                        'student_id',
                        request('student_id')
                    );
                })
            );
        return SearchBootcampResource::collection(
            $query
                ->offset($offset)
                ->limit($limit)
                ->get()
        )->additional([
            'meta' => ['total' => $query->toBase()->getCountForPagination()]
        ]);
    }

    /**
     * @return JsonResponse
     */
    public function specific_bootcamp_list(): JsonResponse
    {
        $query = Bootcamp::query()
            ->select(['id', 'name'])
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->whereIn(
                    'id',
                    request('search')
                )
            )
            ->get();
        return apiResponse($query);
    }

    public function activity($id): mixed
    {
        if (!$this->bootcampRepo->findById($id)) {
            return apiResponse([], 'Bootcamp Not Found', 'error', 404);
        }
        return $this->logOfBootcampBookmaster(
            $id,
            ['id', 'description', 'causer_id', 'event', 'created_at']
        );
    }
}
