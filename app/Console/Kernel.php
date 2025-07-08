<?php

namespace App\Console;

use App\Console\Commands\ClassNotificationToStudentsAtNightCommand;
use App\Console\Commands\ClassNotificationToStudentsTwoHoursBeforeCommand;
use App\Console\Commands\EnrollmentsBooksDispatch;
use App\Console\Commands\FeedUserData;
use App\Console\Commands\NotificationCommand;
use App\Console\Commands\PruneExpiredTokens;
use App\Console\Commands\SyncClassParticipants;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{

    /**
     * Define the application's command schedule.
     *
     * @param Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule
            ->command(SyncClassParticipants::class)
            ->timezone(env('APP_TIMEZONE'))
            ->dailyAt('23:30');

        $schedule
            ->command(EnrollmentsBooksDispatch::class)
            ->timezone(env('APP_TIMEZONE'))
            ->dailyAt('00:30');

        $schedule
            ->command(ClassNotificationToStudentsAtNightCommand::class)
            ->timezone(env('APP_TIMEZONE'))
            ->dailyAt('01:30');

        $schedule
            ->command(ClassNotificationToStudentsTwoHoursBeforeCommand::class)
            ->timezone(env('APP_TIMEZONE'))
            ->hourly();
        $schedule
            ->command(NotificationCommand::class)
            ->timezone(env('APP_TIMEZONE'))
            ->everyMinute();

        //        $schedule
        //            ->command(SyncDashboardApiData::class)
        //            ->timezone(env('APP_TIMEZONE'))
        //            ->everyTwoMinutes();

        $schedule->command(PruneExpiredTokens::class)->daily();

        $schedule->command('telescope:prune')->daily();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');


        require base_path('routes/console.php');
    }

    /**
     * Command to Feed Data from cal.in
     */
    protected $commands = [
        FeedUserData::class,
    ];
}
