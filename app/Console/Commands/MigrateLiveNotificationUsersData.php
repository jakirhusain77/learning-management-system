<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Entities\NotificationUser;

class MigrateLiveNotificationUsersData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate-notification-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    public function displayMemoryUses( $title ){

        $size = memory_get_usage(true);
        $unit =array('b','kb','mb','gb','tb','pb');
        $result =  @round($size/pow(1024,($i=floor(log($size,1024)))),2).' '.$unit[$i];
        $this->info( 'Memory Uses: ' .$title .' : '.$result);
    }

    public function cleanUpMemory()
    {
        gc_collect_cycles();
    }
    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Migrate Notifications Users
        $this->notificationUsersMappingMigrations();
        return 0;
    }

    private function notificationUsersMappingMigrations(): void
    {
        $this->alert('Notifications Users Mapping migration Started ');
        $this->displayMemoryUses( "Starting Migration" );

        foreach (
            DB::connection('staging')
                ->table('tbl_notification_users_mapping')
                ->orderBy('id')
                ->cursor()
            as $user
        ) {
            try {
                NotificationUser::query()->insert([
                    'id' => $user->id,
                    'notification_id' => $user->notification_id,
                    'user_id' => $user->to_user,
                    'read_at' => $user->read_at,
                    'new_comments' => $user->new_comments,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                unset($user);
                $this->displayMemoryUses( "In Loop" );
            } catch (QueryException $e) {
               // $this->error($e->getMessage());
                //Log::channel('live-data-migration')->info($e->getMessage());
                //$this->newLine(1);
            }
        }
        

        $this->displayMemoryUses( "Starting Migration" );
        $this->alert('Notifications Users Mapping migration ended ');
    }
}
