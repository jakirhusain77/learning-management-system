<?php

namespace Modules\Enrollment\Exports;

use App\Models\BootcampBook;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Repositories\Interfaces\EnrollmentRepositoryInterface;

class InternationalEnrollmentBooksExport implements
    FromCollection,
    ShouldQueue,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    public function __construct(
        // private EnrollmentRepositoryInterface $enrollmentRepo
    ) {
    }

    public function collection()
    {
        $enrollments = Enrollment::query()
            ->when(
                !is_null(request('course_batch_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'batch_id',
                    request('course_batch_id')
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))?->addDays()
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'course_id',
                    request('course_id')
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereIn(
                    'package_id',
                    request('package_id')
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->when(
                !is_null(request('bootcamp_name')),
                fn(Builder $builder) => $builder->whereIn(
                    'bootcamp_id',
                    request('bootcamp_name')
                )
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') == Enrollment::NORMAL_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') ==
                        Enrollment::PACKAGE_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') ==
                        Enrollment::PACKAGE_BATCH_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNotNull('package_id')
                    ->whereNotNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name')
            )
            ->when(
                !is_null(request('enrollment_type')) &&
                    request('enrollment_type') ==
                        Enrollment::BOOTCAMP_ENROLLMENT,
                fn(Builder $builder) => $builder
                    ->whereNull('package_id')
                    ->whereNotNull('bootcamp_id')
                    ->whereNotNull('bootcamp_name')
            )
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->where(
                            'enrollment_code',
                            'like',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'package',
                            'name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->with(['student', 'course.books', 'batch'])
            ->withSum(
                'studentAssignments as total_exercises',
                'number_of_exercises'
            )
            ->whereRelation('student', 'country', '!=', 'india')
            ->latest()
            ->get();
        // $enrollments = $this->enrollmentRepo->internationalEnrollmentsSearchWithOutPagination(
        //     relations: ['student', 'course.books', 'batch']
        // );

        $data = [];
        foreach ($enrollments as $enrollment) {
            if (
                !is_null($enrollment->student->address) &&
                !is_null($enrollment->student->pin_code) &&
                !is_null($enrollment->student->country)
            ) {
                // Check if the bootcamp_id is not null
                if (is_null($enrollment->bootcamp_id)) {
                    $books = $enrollment->course->books;
                    if ($books->count() > 0) {
                        foreach ($books as $book) {
                            $data[] = [
                                'order_date' => today()->format('Y-m-d'),
                                'order_no' => '',
                                'student_id' => $enrollment->student->id,
                                'student_name' =>
                                    $enrollment->student->full_name,
                                'email' => $enrollment->student->email,
                                'contact' => $enrollment->student->phone,
                                'course_type' => 'Normal Course',
                                'batch' => $enrollment->batch?->batch_date,
                                'course_bootcamp' =>
                                    $enrollment->course->course_name,
                                'bootcamp_id' => null,
                                'sku' => $book->sku,
                                'book_name' => $book->name,
                                'address' => $enrollment->student->address,
                                'city' => is_null($enrollment->student->city)
                                    ? ''
                                    : $enrollment->student->city,
                                'state' => is_null($enrollment->student->state)
                                    ? ''
                                    : $enrollment->student->state,
                                'country' => $enrollment->student->country,
                                'pin_code' => $enrollment->student->pin_code
                            ];
                        }
                    }
                } else {
                    $books = BootcampBook::query()
                        ->where('bootcamp_id', $enrollment->bootcamp_id)
                        ->get();

                    if ($books->count() > 0) {
                        foreach ($books as $book) {
                            $collection = collect($data);
                            $collection
                                ->where(
                                    'student_id',
                                    '=',
                                    $enrollment->student->id
                                )
                                ->where(
                                    'bootcamp_id',
                                    '=',
                                    $enrollment->bootcamp_id
                                )
                                ->all();
                            if ($collection->count() < $books->count()) {
                                $data[] = [
                                    'order_date' => today()->format('Y-m-d'),
                                    'order_no' => '',
                                    'student_id' => $enrollment->student->id,
                                    'student_name' =>
                                        $enrollment->student->full_name,
                                    'email' => $enrollment->student->email,
                                    'contact' => $enrollment->student->phone,
                                    'course_type' => 'Bootcamp',
                                    'batch' => $enrollment->batch?->batch_date,
                                    'course_bootcamp' => $book->bootcamp_name,
                                    'bootcamp_id' => $book->bootcamp_id,
                                    'sku' => $book->sku,
                                    'book_name' => $book->book_name,
                                    'address' => $enrollment->student->address,
                                    'city' => is_null(
                                        $enrollment->student->city
                                    )
                                        ? ''
                                        : $enrollment->student->city,
                                    'state' => is_null(
                                        $enrollment->student->state
                                    )
                                        ? ''
                                        : $enrollment->student->state,
                                    'country' => $enrollment->student->country,
                                    'pin_code' => $enrollment->student->pin_code
                                ];
                            }
                        }
                    }
                }
            }
        }
        return new Collection($data);
    }

    public function headings(): array
    {
        return [
            'Order Date',
            'Order No',
            'Student ID',
            'Student Name',
            'Email ID',
            'Contact',
            'Course Type',
            'Batch',
            'Course/Bootcamp',
            'SKU',
            'Book Name',
            'Address',
            'City',
            'State',
            'Country',
            'Pin Code'
        ];
    }

    public function map($row): array
    {
        return [
            $row['order_date'],
            $row['order_no'],
            $row['student_id'],
            $row['student_name'],
            $row['email'],
            $row['contact'],
            $row['course_type'],
            $row['batch'],
            $row['course_bootcamp'],
            $row['sku'],
            $row['book_name'],
            $row['address'],
            $row['city'],
            $row['state'],
            $row['country'],
            $row['pin_code']
        ];
    }
}
