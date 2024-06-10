<?php

namespace Modules\Enrollment\Jobs;

use App\Models\DeactivatingComment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Modules\AssignmentTag\Entities\Tag;
use Modules\Course\Entities\Course;
use Modules\CourseBatch\Entities\CourseBatch;
use Modules\CourseBatch\Entities\EdmingleBatch;
use Modules\Enrollment\Emails\EdmingleBatch as EmailsEdmingleBatch;
use Modules\Enrollment\Entities\Enrollment;
use Modules\Enrollment\Http\Traits\EnrollmentTrait;
use Modules\Student\Entities\Student;
use Modules\StudentAssignment\Entities\StudentAssignment;
use Spatie\Activitylog\Models\Activity;

class MultipleEnrollmentBatchMigration implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    protected $enrollmentIds;
    protected $request;
    protected $enrollmentRepo;
    protected $validated;
    protected $enrollment;
    use EnrollmentTrait;
    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($request, $enrollmentIds,  $enrollmentRepo, $validated)
    {
        $this->request = $request;
        $this->enrollmentIds = $enrollmentIds;
        $this->enrollmentRepo = $enrollmentRepo;
        $this->validated = $validated;
    }
    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        
        $this->request['created_by']=$this->request['added_by'];
       $existingBatchCount = 0;
       $batchCreated=false;
       $remove=0;
       $enrollmentCount=count($this->enrollmentIds);

        foreach ($this->enrollmentIds as $enrollments) {
            $dbEnrollment = Enrollment::where('id', $enrollments)->first();

            //$dbEnrollment->load('student');

            // check if same course, batch exist for same student
            $check = Enrollment::query()
                ->where('course_id', $dbEnrollment->course_id)
                ->where('batch_id', $this->validated['batch_id'])
                ->where('student_id', $dbEnrollment->student_id)
                ->where('status', '!=', Enrollment::PENDING)
                ->first();

            if (!$check) {
                // Getting Course Passing Criteria
                $pass_criteria = $this->make_passing_criteria($dbEnrollment->course_id);
                $is_passing_condition_added = $pass_criteria !== 'null' ? 1 : null;

                // get course_expiry_date
                $course = Course::query()->where('id', $dbEnrollment->course_id)->first();
                $expiry_date = Carbon::now()->addDays($course?->duration_days);

                // Save New Enrollment
                $newEnrollment = $this->enrollmentRepo->create([
                    'course_id' => $dbEnrollment->course_id,
                    'reference_package' => $dbEnrollment->reference_package,
                    'bootcamp_id' => $dbEnrollment->bootcamp_id,
                    'bootcamp_name' => $dbEnrollment->bootcamp_name,
                    'batch_assigned_by' => $this->request['added_by'],
                    'type' => $dbEnrollment->type,
                    'batch_id' => $this->validated['batch_id'],
                    'passing_criteria' => $pass_criteria,
                    'is_passing_condition_added' => $is_passing_condition_added,
                    'student_id' => $dbEnrollment->student_id,
                    'status' => $dbEnrollment->status,
                    'is_certified' => $dbEnrollment->is_certified,
                    'course_expiry_date' => $expiry_date,
                    'enrollment_expire_at' => $expiry_date,
                    'ls_order_id' => $dbEnrollment->ls_order_id,
                    'created_by' => $this->request['added_by'],
                    'package_id' => $dbEnrollment->package_id,
                    'dashboard_journey_steps' => $dbEnrollment->dashboard_journey_steps,
                ]);

                // Calling Revenue
                $apiData = Enrollment::where('batch_id', $this->validated['batch_id'])->with(['student', 'batch'])->first();
                $apiUrl = config('app.REVENUE_API_GATEWAY') . '/student/batch/assign';
                $params = [
                    'order_id' => $dbEnrollment->ls_order_id,
                    'batch_id' =>  $apiData->batch_id,
                    'batch_name' => $apiData->batch->batch_date,
                    'student_email' => $dbEnrollment->student->email,
                    'brand_id' => 1,
                ];
                Http::post($apiUrl, $params);

                // Update New Enrolment Code , batch and batch migrated status
                $enrollmentCode = $this->generateEnrollmentCodeForCourse(
                    $newEnrollment->id,
                    $dbEnrollment->course_id,
                    $this->validated['batch_id']
                );
                $this->enrollmentRepo->update($newEnrollment->id, [
                    'batch_id' => $this->validated['batch_id'],
                    'enrollment_code' => $enrollmentCode,
                    'is_batch_migrated' => Enrollment::BATCH_MIGRATED,
                    'enrollment_code_created_at' => now(),
                ]);

                /**
                 * Start of the Activity Log code
                 */
                // Save activity Log
                // Find the second latest enrollment record
                $secondLatestEnrollment = Enrollment::where('course_id', $dbEnrollment->course_id)
                    ->where('student_id', $dbEnrollment->student_id)
                    ->latest('created_at')
                    ->skip(1)
                    ->first();

                if ($secondLatestEnrollment) {
                    // Retrieve the batch date
                    $old_batch_date = CourseBatch::where('id', $secondLatestEnrollment->batch_id)->value('batch_date');
                    $new_batch_date = CourseBatch::where('id', $newEnrollment->batch_id)->value('batch_date');

                    // Create the activity log
                    // Common activity creation for batch migration
                    Activity::create([
                        'log_name' => 'Batch Migrated to ' . $new_batch_date,
                        'description' => 'The batch migration to the ' . $new_batch_date . ' batch',
                        'subject_type' => Enrollment::class,
                        'event' => 'Batch is migrated to other Batch',
                        'subject_id' => $secondLatestEnrollment->id,
                        'causer_id' => $this->request['added_by'],
                    ]);

                    // Determine the description based on conditions
                    if ($this->request['shift_batch'] == 1 && $this->request['shift_assignment'] == 0) {
                        $description = 'Batch migration successfull from the ' . $old_batch_date . ' batch, with all assignments in this batch assigned to this student';
                    } elseif ($this->request['shift_batch'] == 0 && $this->request['shift_assignment'] == 1) {
                        $description = 'Batch migration from the ' . $old_batch_date . ' batch completed successfully, All assignments from previous batches have been assigned to this student';
                    } else {
                        $description = 'Batch migration from the ' . $old_batch_date . ' batch completed successfully';
                    }

                    // Create activity for batch migration with dynamic description
                    Activity::create([
                        'log_name' => 'Batch Migration',
                        'description' => $description,
                        'subject_type' => Enrollment::class,
                        'event' => 'Batch is migrated',
                        'subject_id' => $newEnrollment->id,
                        'causer_type' => null,
                        'causer_id' =>  $this->request['added_by'],
                        'properties' => null, // You can modify this if needed
                    ]);
                }
                /**
                 * End of the Activity Log code
                 */

                // Attach the batch migrated tag
                $tag = Tag::query()->firstOrCreate([
                    'name' => 'Batch Migrated',
                    'type' => Tag::ENROLLMENT_TAG,
                    'status' => Tag::ACTIVE,
                    'created_by' => $this->request['added_by']
                ]);
                $newEnrollment->tags()->attach($tag->id, []);


                // Comment on the previous enrollment
                $dbEnrollment->comments()->save(
                    DeactivatingComment::query()->create([
                        'comment' =>
                        'Migrated to ' .
                            $newEnrollment->batch->batch_date .
                            ' batch with enrollment code of ' .
                            $enrollmentCode,
                        'status' => DeactivatingComment::DEACTIVE,
                        'created_by' => $this->request['added_by']
                    ])
                );

                //Deactivate the previous enrollment
                $dbEnrollment->update(['status' => Enrollment::PENDING]);
                \Log::info('update');
                /**
                 * Assignment Shifting Related
                 */
                // assign old assignments to new enrollment or assign new assignments
                if ($this->request['shift_batch'] == 1) {
                    $userId = $this->request['added_by'] ?? 1;
                    $this->request['course_id'] = $newEnrollment->course_id;
                    $student = Student::find($newEnrollment->student_id);
                    $studentEmail = $student ? $student->email : null;
                    BatchsAssignmentsJob::dispatch($this->request, $newEnrollment->id, $userId, $studentEmail);
                }
                // \Log::info('course'.$this->request['course_id']);
                \Log::info('assignments');
                // assign old assignments to new enrollment or assign new assignments
                \Log::info($newEnrollment->id);
                $bootcampEnrollmentId = $newEnrollment->id;
                if ($this->request['shift_assignment'] == 1) {
                    $updateData = ['enrollment_id' => $bootcampEnrollmentId];

                    if (array_key_exists('submission_last_date', $this->request)) {
                        $updateData['submission_last_date'] = $this->request['submission_last_date'];
                    }

                    StudentAssignment::where('enrollment_id', $dbEnrollment->id)
                        ->update($updateData);

                    //this function will add new entry in first assignment log if type is subjective
                    // $this->firstAssignmentLogForBatchMigration($enrollment->id, $bootcampEnrollmentId);
                }
                \Log::info('assignments2');
                // if batch is exist at edmingle then remove student from old batch
                if ($dbEnrollment->edmingle_batch_id  && $dbEnrollment->student_id) {
                    $student = Student::find($dbEnrollment->student_id);
                    $studentLmsId = $student->lms_id;
                    $edmingleBatchId = EdmingleBatch::where('id', $dbEnrollment->edmingle_batch_id)->first();
                    if ($edmingleBatchId->edmingle_batch_id) {
                        $this->removeStudentToEdmingleBatch($edmingleBatchId->edmingle_batch_id, $studentLmsId);
                        $remove++;
                        sleep(2);
                    }
                }
                \Log::info('ed');
                // if status == 1 then update enrollment edmingle batch id
                if ($this->request['status'] == 1) {
                    $edmingleBatch_id =  EdmingleBatch::where('batch_id', $this->validated['batch_id'])
                        ->where('course_id', $newEnrollment->course_id)
                        ->first();
                    if ($edmingleBatch_id) {
                        $this->enrollmentRepo->update($newEnrollment->id, [
                            'edmingle_batch_id' => $edmingleBatch_id->id,
                        ]);
                        $this->assignStudentToEdmingleBatch($this->request, $edmingleBatch_id->edmingle_batch_id, $newEnrollment, 1);
                        sleep(2);
                    }
                }

                \Log::info('ed2');
                // call method to create batch at endmingle side
                if ($this->request['status'] == 3 || $this->request['status'] == 2) {
                    $edmingleBatch_id =  EdmingleBatch::where('batch_id', $this->validated['batch_id'])
                        ->where('course_id', $newEnrollment->course_id)
                        ->first();
                    if ($edmingleBatch_id) {
                        $this->enrollmentRepo->update($newEnrollment->id, [
                            'edmingle_batch_id' => $edmingleBatch_id->id,
                        ]);
                        $this->assignStudentToEdmingleBatch($this->request, $edmingleBatch_id->edmingle_batch_id, $newEnrollment, 1);
                        $existingBatchCount++;
                        sleep(2);
                    } else {
                        $response = $this->createEdmingleBatch($this->request, $newEnrollment, null, migrate: 1,);
                        if ($response) {
                            $batchCreated = true;
                        }
                        sleep(2);
                    }
                }

                \Log::info('ed3');
            }
        }
        $user=$this->request['added_by'];
                    \Log::info($user);
                    $email=User::where('id',$user)->pluck('email');
                    \Log::info($email);
                    \Log::info($existingBatchCount);
                \Log::info($remove);
                \Log::info($batchCreated);
            Mail::to($email)->queue(
                new EmailsEdmingleBatch($existingBatchCount,$remove,$batchCreated,$enrollmentCount)
            );
    }
}
