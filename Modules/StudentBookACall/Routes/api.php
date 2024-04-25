<?php

use Illuminate\Http\Request;
use Modules\StudentBookACall\Http\Controllers\InstructorController;
use Modules\StudentBookACall\Http\Controllers\MeetingBookingController;
use Modules\StudentBookACall\Http\Controllers\StudentBookACallController;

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

// Route::middleware('auth:api')->get('/studentbookacall', function (Request $request) {
//     return $request->user();
// });

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {

        /**
         * Routes For Events
         */
        Route::post('event/create', [StudentBookACallController::class, 'createEvent']);
        Route::get('event/{userId}', [StudentBookACallController::class, 'getUserEvent']);

        /**
         * Routes For Instructor
         */

        Route::get('instructors', [InstructorController::class, 'index']);
        Route::get('instructors/export', [InstructorController::class, 'export']);



        /**
         * Routes For Booking
         */

        Route::post('booking/create/{userId}', [MeetingBookingController::class, 'createBooking']);
        Route::get('meetings/{userId}', [MeetingBookingController::class, 'myMeetings']);
        Route::get('export/meetings/{userId}', [MeetingBookingController::class, 'export']);
    });
