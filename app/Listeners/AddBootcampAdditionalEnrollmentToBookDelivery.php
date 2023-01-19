<?php

namespace App\Listeners;

use App\Console\Commands\EnrollmentsBooksDispatch;
use App\Events\BootcampAdditionalEnrollmentAdded;
use Modules\BookDeliveryLog\Entities\BookDeliveryLog;

class AddBootcampAdditionalEnrollmentToBookDelivery
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param BootcampAdditionalEnrollmentAdded $event
     * @return void
     */
    public function handle(BootcampAdditionalEnrollmentAdded $event): void
    {
        $enrollment = $event->enrollment;
        if ($enrollment?->course?->courseBooksMapping) {
            foreach ($enrollment?->course?->courseBooksMapping as $mapping) {
                $deliverAbleStatus = app(
                    EnrollmentsBooksDispatch::class
                )->getBookDeliverableStatus($enrollment, $mapping?->book?->sku);

                BookDeliveryLog::query()->create([
                    'enrollment_id' => $enrollment->id,
                    'book_id' => $mapping->book_id,
                    'bootcamp_id' => $enrollment->bootcamp_id,
                    'student_id' => $enrollment->student_id,
                    'course_id' => $enrollment->course_id,
                    'student_code' => $enrollment->student->reg_code,
                    'student_name' => $enrollment->student->full_name,
                    'phone_number' => $enrollment->student->phone,
                    'student_email' => $enrollment->student->email,
                    'course_type' => BookDeliveryLog::BOOTCAMP_COURSE,
                    'course_or_bootcamp_name' => $enrollment->bootcamp_name,
                    'sku' => $mapping->book->sku,
                    'book_name' => $mapping->book->name,
                    'address' => $enrollment->student->address,
                    'city' => $enrollment->student->city,
                    'state' => $enrollment->student->state,
                    'country' => $enrollment->student->country,
                    'pin_code' => $enrollment->student->pin_code,
                    'is_sent' => BookDeliveryLog::NOT_SENT,
                    'sent_on' => null,
                    'is_deliverable' => $deliverAbleStatus,
                    'is_additional' => BookDeliveryLog::IS_ADDITIONAL
                ]);
            }
        }
    }
}
