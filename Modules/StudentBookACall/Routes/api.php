<?php

use Illuminate\Http\Request;
use Modules\StudentBookACall\Http\Controllers\InstructorController;
use Modules\StudentBookACall\Http\Controllers\MeetingBookingController;
use Modules\StudentBookACall\Http\Controllers\EventController;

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


Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {

        /**
         * Routes For Events
         */
        Route::get('/events', [EventController::class, 'index']);
        Route::post('event/create', [EventController::class, 'createEvent']);
        Route::get('event/{userId}', [EventController::class, 'getUserEvent']);
        Route::put('event/edit/{eventId}', [EventController::class, 'editEvent']);
        Route::delete('event/delete/{eventId}', [EventController::class, 'deleteEvent']);


        /**
         * Routes For Instructor
         */

        Route::get('instructors', [InstructorController::class, 'index']);
        Route::get('instructors/export', [InstructorController::class, 'export']);



        /**
         * Routes For Booking
         */

        Route::post('booking/create/{studentId}', [MeetingBookingController::class, 'createBooking']);
        Route::get('meetings/{userId}', [MeetingBookingController::class, 'myMeetings']);
        Route::get('export/meetings/{userId}', [MeetingBookingController::class, 'export']);
        Route::post('booking/{bookingId}/cancel', [MeetingBookingController::class, 'cancelBooking']);

        /**
         * Routes For Team
         */
        Route::apiResource('teams', TeamController::class);
    });
