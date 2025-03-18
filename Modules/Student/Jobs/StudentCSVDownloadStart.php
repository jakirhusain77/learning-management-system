<?php

namespace Modules\Student\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Modules\Course\Entities\Course;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Student\Emails\StudentCSVCompletedMail;
use Modules\Student\Entities\Student;
use Carbon\Carbon;
use Modules\Student\Notifications\StudentCSVCompletedNotification;

class StudentCSVDownloadStart implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(
        protected User $user,
        protected array $request,
        protected array $data
    ) {
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(): void
    {
        $filename = 'students-' . time() . $this->user->id . '.csv';

        $fileS3Path = 'exports/tmp/students';

        $data = [
            'user_name' => $this->user->full_name,
            'csv_from_listing' => 'Student',
            'subject1' => 'Student CSV Export Started',
            'subject2' => 'Student CSV Export file Download',
            'file_name' => $filename
        ];

        $storageInstance = Storage::disk('s3');

        if (!File::exists(storage_path() . '/tmp')) {
            File::makeDirectory(storage_path() . '/tmp', force: true);
        }

        $localFileName = storage_path("tmp/{$filename}");

        $handle = fopen($localFileName, 'w');

        fputcsv($handle, [
            'Student Id',
            'Registration Date',
            'Name',
            'Country Code',
            'Email',
            'Gender',
            'Date Of Birth',
            'Mobile',
            'Address',
            'city',
            'Pin Code',
            'Status',
            'Courses',
            'Packages',
            'Bootcamp',
            'enrollment_form_filled',
            'Student’s availability for taking calls',
            
        ]);

        $this->getStudents()->chunk(5000)->each(function ($students) use ($handle) {
            foreach ($students as $student) {
            $courseArr = [];
            $packageArr = [];
            $bootcampArr = [];

            $courses = $student->enrollments->map(
                fn ($enrollment) => $enrollment?->course?->course_name
            );
            foreach ($courses as $val) {
                $courseArr[] = $val;
            }
            $courses = implode(',', $courseArr);

            $packages = $student->enrollments->map(
                fn ($enrollment) => $enrollment?->package?->name
            );
            foreach ($packages as $val) {
                $packageArr[] = $val;
            }
            $packages = implode(',', $packageArr);
            $bootcamps = $student->enrollments->map(
                fn ($enrollment) => $enrollment?->bootcamp_name
            );
            foreach ($bootcamps as $val) {
                $bootcampArr[] = $val;
            }
            $bootcamp = implode(',', $bootcampArr);
            $enrollment_form_filled =
                $student->enrollment_form_filled_at != null ? 'Y' : 'N';

            // CHECK FOR SPECIFIC COURSE
            if (Arr::has($this->request, 'course_id')) {
                $courseArr = [];
                $courses = '';
                foreach ($this->request['course_id'] as $value) {
                $course = Course::where('id', $value)->first();
                $enrollment = Enrollment::where('course_id', $value)
                    ->where('student_id', $student->id)
                    ->first();
                if ($enrollment) {
                    $courseArr[] = $course->course_name;
                }
                }
                $courses = implode(',', $courseArr);
            }

            fputcsv($handle, [
                $student->id,
                Carbon::parse($student->created_at)->format('d-m-Y'),
                $student->full_name,
                $student->countryRelation?->phone_code,
                $student->email,
                $student->gender,
                $student->date_of_birth ? Carbon::parse($student->date_of_birth)->format('d-m-Y') : null,
                $student->phone,
                $student->address,
                $student->city,
                $student->pin_code,
                $student->status == 1 ? 'Active' : 'Inactive',

                $courses,
                $packages,
                $bootcamp,
                $enrollment_form_filled,
                getStudentWeeklyAvailability($student->weekdayAvailability),
            ]);
            }
        });
        $storageInstance->putFileAs(
            $fileS3Path,
            new \Illuminate\Http\File($localFileName),
            $filename
        );

        $s3FileUrl = $storageInstance->url($fileS3Path . '/' . $filename);
        $data['path'] = $s3FileUrl;

        File::delete($localFileName);

        $this->user->notifyNow(
            new StudentCSVCompletedNotification($this->user, $s3FileUrl)
        );

        Mail::to($this->user->email)->send(
            new StudentCSVCompletedMail(data: $data)
        );
    }

    /**
     * @return LazyCollection
     */
    private function getStudents(): LazyCollection
    {
        $data = collect($this->data);
        return Student::query()
            ->withSearchAndFilters($this->request, $data)
            ->with(['weekdayAvailability.weekDay', 'weekdayAvailability.range'])
            ->latest('id')
            ->lazy();
    }

    // function phone($phone)
    // {
    //     if($phone->countryRelation?->phone_code!=0)
    //         {
    //            return[ 
    //             // 'id' => $student->id,
    //             // 'reg_code'=>$student->reg_code,
    //             // 'full_name'=>$student->full_name,
    //             // 'email'=>$student->email,
    //             'phone'=>$phone->countryRelation?->phone_code.$phone->phone,      
    //             // 'status'=>$student->status,
    //           ];
    //         }
    //         else
    //         {
    //             return[
    //                 // 'id' => $student->id,
    //                 // 'reg_code'=>$student->reg_code,
    //                 // 'full_name'=>$student->full_name,
    //                 // 'email'=>$student->email,
    //                 'phone'=>$phone->phone,
    //                 // 'status'=>$student->status,
    //                   ];
    //         }
    // }
}
