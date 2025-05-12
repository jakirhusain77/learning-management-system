<?php

namespace Modules\Enrollment\Jobs;

use App\Models\BootcampBook;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use League\Csv\CannotInsertRecord;
use League\Csv\Writer;
use Modules\Enrollment\Emails\EnrollmentBookCSVCompletedMail;
use Modules\Enrollment\Emails\EnrollmentCSVCompletedMail;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Notifications\EnrollmentBookCsvExportingCompleted;

class InternationalEnrollmentBookCSVDownload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(protected User $user, protected array $request)
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws FileNotFoundException
     */
    public function handle(): void
    {
        $filename = 'enrollments-book-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/enrollments-book';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Enrollments Book',
            'subject1' => 'Enrollments Book CSV Export Started',
            'subject2' => 'Enrollments Book CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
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
        ]);

        foreach ($this->getEnrollments() as $value) {
            fputcsv($handle, $value);
        }

        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new EnrollmentBookCsvExportingCompleted($this->user, $s3FileUrl)
        );

      

        Mail::to($this->user->email)->send(
            new EnrollmentBookCSVCompletedMail(data: $data)
        );
    }

    private function getEnrollments()
    {
        $enrollments = $this->queryEnrollments();
        return $this->processEnrollmentsData($enrollments);
    }

    private function queryEnrollments()
    {
        $query = Enrollment::query();
        
        $this->applyInternationalFilter($query);
        $this->applyBatchFilter($query);
        $this->applyDateFilters($query);
        $this->applyCourseFilter($query);
        $this->applyPackageFilter($query);
        $this->applyStatusFilter($query);
        $this->applyBootcampFilter($query);
        $this->applyEnrollmentTypeFilters($query);
        $this->applyBatchAssignmentFilter($query);
        $this->applySearchFilter($query);
        
        return $query->with(['student', 'course', 'batch'])
            ->withSum('studentAssignments as total_exercises', 'number_of_exercises')
            ->latest('id')
            ->lazy();
    }

    private function applyInternationalFilter($query)
    {
        if (Arr::has($this->request, 'type') && $this->request['type'] == 'international') {
            $query->whereRelation('student', 'country', 'NOT LIKE', '%' . 'india' . '%');
        }
    }

    private function applyBatchFilter($query)
    {
        if (Arr::has($this->request, 'course_batch_id')) {
            $query->whereIn('batch_id', $this->request['course_batch_id']);
        }
    }

    private function applyDateFilters($query)
    {
        if (Arr::has($this->request, 'date_from') && $this->request['date_from'] !== '') {
            $dateFrom = Carbon::make($this->request['date_from']);
            
            if (Arr::has($this->request, 'date_to') && $this->request['date_to'] !== '') {
                $dateTo = Carbon::make($this->request['date_to']);
                $query->whereBetween('created_at', [$dateFrom, $dateTo?->addDays()]);
            } else {
                $query->where('created_at', '>', $dateFrom);
            }
        } elseif (Arr::has($this->request, 'date_to') && $this->request['date_to'] !== '') {
            $query->where('created_at', '<', Carbon::make($this->request['date_to'])?->addDays());
        }
    }

    private function applyCourseFilter($query)
    {
        if (Arr::has($this->request, 'course_id')) {
            $query->whereIn('course_id', $this->request['course_id']);
        }
    }

    private function applyPackageFilter($query)
    {
        if (Arr::has($this->request, 'package_id')) {
            $query->whereIn('package_id', $this->request['package_id']);
        }
    }

    private function applyStatusFilter($query)
    {
        if (Arr::has($this->request, 'status')) {
            $query->where('status', $this->request['status']);
        }
    }

    private function applyBootcampFilter($query)
    {
        if (Arr::has($this->request, 'bootcamp_name')) {
            $query->whereIn('bootcamp_id', $this->request['bootcamp_name']);
        }
    }

    private function applyEnrollmentTypeFilters($query)
    {
        if (Arr::has($this->request, 'enrollment_type')) {
            if ($this->request['enrollment_type'] == Enrollment::NORMAL_ENROLLMENT) {
                $query->whereNull('package_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name');
            } elseif ($this->request['enrollment_type'] == Enrollment::PACKAGE_ENROLLMENT) {
                $query->whereNotNull('package_id')
                    ->whereNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name');
            } elseif ($this->request['enrollment_type'] == Enrollment::PACKAGE_BATCH_ENROLLMENT) {
                $query->whereNotNull('package_id')
                    ->whereNotNull('batch_id')
                    ->whereNull('bootcamp_id')
                    ->whereNull('bootcamp_name');
            } elseif ($this->request['enrollment_type'] == Enrollment::BOOTCAMP_ENROLLMENT) {
                $query->whereNull('package_id')
                    ->whereNotNull('bootcamp_id')
                    ->whereNotNull('bootcamp_name');
            }
        }
    }

    private function applyBatchAssignmentFilter($query)
    {
        if (Arr::has($this->request, 'is_batch_assigned')) {
            if ($this->request['is_batch_assigned'] == Enrollment::BATCH_ASSIGNED) {
                $query->whereNotNull('batch_id');
            } elseif ($this->request['is_batch_assigned'] == Enrollment::BATCH_NOT_ASSIGNED) {
                $query->whereNull('batch_id');
            }
        }
    }

    private function applySearchFilter($query)
    {
        if (Arr::has($this->request, 'search')) {
            $query->where(function ($q) {
                $q->where('enrollment_code', 'like', $this->request['search'] . '%')
                    ->orWhereRelation('student', 'full_name', 'LIKE', $this->request['search'] . '%')
                    ->orWhereRelation('student', 'email', 'LIKE', $this->request['search'] . '%')
                    ->orWhereRelation('student', 'phone', 'LIKE', $this->request['search'] . '%')
                    ->orWhereRelation('package', 'name', 'LIKE', $this->request['search'] . '%');
            });
        }
    }

    private function processEnrollmentsData($enrollments)
    {
        $data = [];
        foreach ($enrollments as $enrollment) {
            if ($this->hasValidAddress($enrollment->student)) {
                if (is_null($enrollment->bootcamp_id)) {
                    $this->processCourseBooks($enrollment, $data);
                } else {
                    $this->processBootcampBooks($enrollment, $data);
                }
            }
        }
        return $data;
    }

    private function hasValidAddress($student)
    {
        return !is_null($student->address) &&
               !is_null($student->pin_code) &&
               !is_null($student->country);
    }

    private function processCourseBooks($enrollment, &$data)
    {
        $books = $enrollment->course->books;
        if ($books->count() > 0) {
            foreach ($books as $book) {
                $data[] = $this->createBookDataRow($enrollment, $book, 'Normal Course', $enrollment->course->course_name);
            }
        }
    }

    private function processBootcampBooks($enrollment, &$data)
    {
        $books = BootcampBook::query()
            ->where('bootcamp_id', $enrollment->bootcamp_id)
            ->get();

        if ($books->count() > 0) {
            foreach ($books as $book) {
                $collection = collect($data);
                $existingEntries = $collection
                    ->where('student_id', '=', $enrollment->student->id)
                    ->where('bootcamp_id', '=', $enrollment->bootcamp_id)
                    ->all();
                    
                if (count($existingEntries) < $books->count()) {
                    $data[] = $this->createBookDataRow($enrollment, $book, 'Bootcamp', $book->bootcamp_name, true);
                }
            }
        }
    }

    private function createBookDataRow($enrollment, $book, $courseType, $courseName, $isBootcamp = false)
    {
        $student = $enrollment->student;
        return [
            today()->format('Y-m-d'),
            '',
            $student->id,
            $student->full_name,
            $student->email,
            $student->phone,
            $courseType,
            $enrollment->batch?->batch_date,
            $courseName,
            $isBootcamp ? $book->sku : $book->sku,
            $isBootcamp ? $book->book_name : $book->name,
            $student->address,
            is_null($student->city) ? '' : $student->city,
            is_null($student->state) ? '' : $student->state,
            $student->country,
            $student->pin_code
        ];
    }
}
