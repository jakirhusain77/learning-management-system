<?php

use Illuminate\Support\Facades\Route;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachCallScheduleController;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachController;
use Modules\PerformanceCoach\Http\Controllers\PerformanceCoachStudentsController;
use Modules\StudentPerformanceCoach\Http\Controllers\StudentPerformanceCoachController;

Route::middleware(['auth:sanctum', 'json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('pc-allocation/coach-select', [
            PerformanceCoachController::class,
            'coach_list'
        ])->name('performance_coach.coach_list');
        Route::get('search/pc-allocation/coach-select/with-array-of-id', [
            PerformanceCoachController::class,
            'coach_list_with_array_of_id'
        ]);
        Route::get('/pc-master', [
            PerformanceCoachController::class,
            'coach_list_details'
        ])->name('performance_coach.coach_list_details');
        Route::post('pc-allocate', [
            PerformanceCoachController::class,
            'pc_allocate'
        ])->name('performance_coach.pc_allocate');
        Route::get('pc-dashboard/allocation', [
            PerformanceCoachController::class,
            'pc_dashboard_allocation'
        ])->name('pc_dashboard_allocation');
        Route::get('pc-dashboard/callSchedule/{callType}', [
            PerformanceCoachController::class,
            'pc_dashboard_call_schedule'
        ])->name('pc_dashboard_call_schedule');
        Route::patch('update-call/{callId}', [
            PerformanceCoachController::class,
            'update_call'
        ]);
        Route::patch('update-call-link/{callId}', [
            PerformanceCoachController::class,
            'update_call_link'
        ]);
        Route::get('pc-allocation', [
            PerformanceCoachStudentsController::class,
            'index'
        ])->name('performance-coach.allocation');
        Route::get('pc-details/{user}/allocation', [
            PerformanceCoachStudentsController::class,
            'show'
        ])
            ->where('user', '[0-9]+')
            ->name('pc-details.user.allocation');

        Route::get('pc-details/{user}/callSchedule', [
            PerformanceCoachCallScheduleController::class,
            'show'
        ])
            ->where('user', '[0-9]+')
            ->name('pc-details.user.callSchedule');

        Route::get('pc-master/export', [
            PerformanceCoachController::class,
            'export'
        ])->name('performance-coach.export');

        Route::get('/call-history/{student}/{callType}', [
            PerformanceCoachCallScheduleController::class,
            'studentCallHistory'
        ])->where('studentId', '[0-9]+');

        // NEW API ADDED WHICH WAS ASSIGNED TO UMAIR
        Route::get('/slots/{date}', [
            PerformanceCoachController::class,
            'slotsIndex'
        ]);

        Route::get('date-range-slots/{startDate?}/{endDate?}', [
            PerformanceCoachController::class,
            'getSlotsAndRanges'
        ]);

        Route::post('check-conflict-schedule', [
            PerformanceCoachCallScheduleController::class,
            'checkConflictSchedule'
        ]);

        Route::get('schedule-log/{call_id}', [
            StudentPerformanceCoachController::class,
            'schedule_log'
        ]);

        Route::post('mark-unavailablity', [
            PerformanceCoachCallScheduleController::class,
            'markUnavailable'
        ]);

        Route::patch('mark-availablity/{slot}', [
            PerformanceCoachCallScheduleController::class,
            'markAvailable'
        ]);

        Route::patch('/book-slot/{pc_call_schedule_id}', [
            PerformanceCoachCallScheduleController::class,
            'updateBookSlot'
        ]);

        Route::get('/schedule-slots-date', [
            PerformanceCoachCallScheduleController::class,
            'scheduleSlotsDates'
        ]);

        Route::get('/pc/export/active-allocation', [
            PerformanceCoachStudentsController::class,
            'export'
        ]);

        Route::patch('/performance-coaching/update/status/{student}', [
            PerformanceCoachStudentsController::class,
            'performanceCoachingUpdateStatus'
        ])->name('admin.performance-coaching.update.status');

        // Past call analytics
        Route::get('/call-analytics', [
            PerformanceCoachCallScheduleController::class,
            'callAnalytics'
        ])->name('performance-coaching.call-analytics');
    });

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/performance-coach/slots/booked', [
            StudentPerformanceCoachController::class,
            'bookedSlots'
        ]);
    });

Route::middleware(['json.response'])
    ->prefix('v1')
    ->group(function () {
        Route::get('/performance-coach/slots/booked', [
            StudentPerformanceCoachController::class,
            'bookedSlots'
        ]);
    });
