<?php

use Illuminate\Http\Request;
use Modules\StudentBookACall\Http\Controllers\BookACallCourseController;
use Modules\StudentBookACall\Http\Controllers\BookACAllUtilityController;
use Modules\StudentBookACall\Http\Controllers\InstructorController;
use Modules\StudentBookACall\Http\Controllers\MeetingBookingController;
use Modules\StudentBookACall\Http\Controllers\EventController;
use Modules\StudentBookACall\Http\Controllers\StudentMeetingController;
use Modules\StudentBookACall\Http\Controllers\TeamController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//Open URL
Route::post('update-recording-url', [MeetingBookingController::class, 'updateRecordingUrl']);
Route::get('member-list', [InstructorController::class, 'memberList']);
Route::post('users/has-event-update', [EventController::class, 'updateHasEvent']);



Route::post('/check-email', [EventController::class, 'checkStudentEmail']);

Route::get('remove-meetingId/{meetingId}', [StudentMeetingController::class, 'removeMeetingId']);

Route::get('/feedback-from-email/{studentEmail}', [
    StudentMeetingController::class,
    'feedBackFromEmail'
])->name('feedback.from.email');



Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {

        /**
         * Routes For Events
         */

        Route::get('resend/register/email/{userId}', [InstructorController::class, 'resendRegisterEmail']);

        Route::post('resend/register/email/{userId}', [InstructorController::class, 'resendRegisterEmail']);

        Route::get('/events/{userId}', [EventController::class, 'index']);

        Route::get('admin/events/{userId}', [EventController::class, 'adminIndex']);

        Route::post('team/reschedule', [MeetingBookingController::class, 'teamReschedule']);


        Route::post('team-event', [EventController::class, 'createTeamEvent']);

        Route::get('team-event/{teamId}', [EventController::class, 'teamEvents']);



        Route::delete('event/delete/{eventId}', [EventController::class, 'deleteEvent']);

        Route::get('timeZone', [EventController::class, 'getTimeZone']);




        /**
         * Routes For Instructor
         */

        Route::get('instructors', [InstructorController::class, 'index']);
        Route::get('member-list', [InstructorController::class, 'memberList']);

        Route::get('instructors/export', [InstructorController::class, 'export']);

        Route::get('team/instructors', [InstructorController::class, 'TeamIndex']);

        Route::post('instructor/review/{instructorId}', [InstructorController::class, 'storeInstructorReview']);

        Route::get('slots', [StudentMeetingController::class, 'getSlots']);

        /**
         * Routes For Booking
         */

        Route::get('meetings/{userId}', [MeetingBookingController::class, 'myMeetings']);

        Route::get('/get-token', [TeamController::class, 'getToken']);

        Route::get('personal-meetings/slots', [MeetingBookingController::class, 'personalMeetingsSlots']);

        Route::get('/defaultTeamById', [TeamController::class, 'getDefaultTeamById']);


        Route::get('export/meetings/{userId}', [MeetingBookingController::class, 'export']);

        Route::post('booking/{bookingId}/cancel', [MeetingBookingController::class, 'cancelBooking']);

        Route::get('booking/reschedule/{id}', [MeetingBookingController::class, 'rescheduleShow']);

        Route::put('booking/edit/{bookingId}', [MeetingBookingController::class, 'editBookingInstructor']);

        Route::get('personal-meetings', [MeetingBookingController::class, 'personalMeetings']);

        Route::get('team-slots', [StudentMeetingController::class, 'getTeamSlots']);


        /**
         * Routes For Team
         */
        Route::get('teams', [TeamController::class, 'index']);

        Route::get('new-teams', [TeamController::class, 'newTeamindex']);


        Route::get('team-filter', [TeamController::class, 'teamFilterList']);

        Route::post('default-team', [TeamController::class, 'storeDefaultTeam']);

        Route::get('booking-calls/default-team', [TeamController::class, 'getDefaultTeam']);

        Route::post('delete-default-team', [TeamController::class, 'deleteDefaultTeam']);



        Route::put('teams/{id}', [TeamController::class, 'update']);

        Route::post('team-members', [TeamController::class, 'AddTeamMember']);

        Route::get('my-team', [TeamController::class, 'myTeam']);



        /**
         * Routes For Availability
         */

        Route::get('login-bookcall/{user}', [EventController::class, 'loginToBookACall']);

        Route::post('/import-csv', [BookACAllUtilityController::class, 'importUserCsv'])->name('users.importCsv');
    });


/**
 * Student Route
 *
 */

Route::middleware(['auth:student', 'json.response'])
    ->prefix('student/v1')
    ->group(
        function () {

            Route::get('/events/{userId}', [EventController::class, 'index']);

            Route::get('event/{eventId}', [EventController::class, 'getEventUser']);

            Route::get('student-meetings', [StudentMeetingController::class, 'studentMeetings']);

            Route::get('slots', [StudentMeetingController::class, 'getSlots']);




            Route::post('student/review', [StudentMeetingController::class, 'storeStudentReview']);

            Route::post('booking/{bookingId}/cancel', [MeetingBookingController::class, 'cancelBooking']);

            Route::get('courses/instructor/{courseId}', [BookACallCourseController::class, 'getInstructorsOfCourse']);

            Route::post('team/reschedule', [MeetingBookingController::class, 'teamReschedule']);

            Route::get('student/courses', [BookACallCourseController::class, 'getCoursesForStudent']);

            Route::post('booking/create', [MeetingBookingController::class, 'createBooking']);

            Route::put('booking/edit/{bookingId}', [MeetingBookingController::class, 'editBooking']);

            Route::post('no-show-student/{bookingId}', [StudentMeetingController::class, 'noShowStudent']);

            Route::delete('no-show-student-delete/{bookingId}', [StudentMeetingController::class, 'noShowStudentDelete']);

            Route::get('booking/reschedule/{id}', [MeetingBookingController::class, 'rescheduleShow']);


            /** Common */
            Route::get('timezones', [MeetingBookingController::class, 'timezones']);

            /*** Team */
            Route::get('teams', [TeamController::class, 'index']);

            Route::post('team-booking', [TeamController::class, 'createTeamBooking']);

            Route::get('team-slots', [StudentMeetingController::class, 'getTeamSlots']);

            Route::get('team-event/{teamId}', [EventController::class, 'teamEvents']);

            Route::post('mark-as-complete/{bookingId}', [StudentMeetingController::class, 'markAsComplete']);

            Route::get('get-teamMember/{teamId}', [TeamController::class, 'getTeamMember']);

            Route::put('meeting/add-rating/{meeting_id}', [StudentMeetingController::class, 'addMeetingRating']);

            Route::get('student/packages/name', [BookACallCourseController::class, 'getPackageNameForStudent']);

            Route::get('student-dashboard-meetings', [StudentMeetingController::class, 'studentDashboardMeetings']);
        }
    );
