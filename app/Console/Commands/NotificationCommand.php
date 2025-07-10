<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Notification\Entities\Notification;
use Modules\Notification\Jobs\CreateNotificationForSpecificStudents;

class NotificationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notification-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        $notification = Notification::where('status', '=', 0)->where('scheduled_time', '<=', now())->get();
        foreach ($notification as $item) {

            
           
            CreateNotificationForSpecificStudents::dispatch(
                json_decode($item->request_data, true),
              //  auth()->user(),
                $item->id
            )->onQueue('default_medium');
            $item->status = 1;
            $item->sent_at = now();
            $item->save();
          
        }
    }
}
