<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachController;
use Modules\StudentPerformanceCoach\Http\Controllers\StudentPerformanceCoachController;

Route::middleware(['auth:student', 'json.response','last.login'])
    ->prefix('student/v1')
    ->group(function () {
        Route::post('issue-report', [
            StudentPerformanceCoachController::class,
            'issuePerformanceCoachNotAllocated'
        ]);

        Route::get('/pc-call-schedule/{callType}', [
            StudentPerformanceCoachController::class,
            'studentCallHistory'
        ]);
        Route::patch('/share-feedback/{callId}', [
            StudentPerformanceCoachController::class,
            'shareFeedback'
        ]);
        Route::patch('/issue-report/{callId}', [
            StudentPerformanceCoachController::class,
            'issueReport'
        ]);
        Route::get('/get-call-date', [
            StudentPerformanceCoachController::class,
            'getCallDate'
        ]);

        Route::get('/slots/{date}', [
            StudentPerformanceCoachController::class,
            'slotsIndex'
        ]);

        Route::get('date-range-slots', [
            PerformanceCoachController::class,
            'getSlotsAndRanges'
        ]);

        Route::post('/book-slot', [
            StudentPerformanceCoachController::class,
            'bookSlot'
        ]);

        Route::post('/student-availability', [
            StudentPerformanceCoachController::class,
            'studentWeekdayAvailability'
        ]);

        Route::post('/performance-coaching/update/status', [
            StudentPerformanceCoachController::class,
            'performanceCoachingUpdateStatus'
        ]);

        Route::patch('/book-slot/{pc_call_schedule_id}', [
            StudentPerformanceCoachController::class,
            'updateBookSlot'
        ]);

        Route::get('schedule-log/{call_id}', [
            StudentPerformanceCoachController::class,
            'schedule_log'
        ]);

        Route::get('/schedule-slots-date', [
            StudentPerformanceCoachController::class,
            'scheduleSlotsDates'
        ]);

        Route::get('/general-range-slots', [
            StudentPerformanceCoachController::class,
            'generalRangeSlots'
        ]);

        Route::get('/timezones-for-availability', [
            StudentPerformanceCoachController::class,
            'timezonesForAvailability'
        ]);

       
    });
