<?php

namespace App\Console\Commands\LiveDbSeeding;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Modules\Enrollment\Entities\Enrollment;

class EnrollmentExpiry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'enrollment_expiry:migrate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is for enrollment expiry date update';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->displayMemoryUses('Starting Migration');

        //Migrate Courses
        $this->enrollmentExpiryMigration();

        return 0;
    }

    public function displayMemoryUses($title)
    {
        $size = memory_get_usage(true);
        $unit = ['b', 'kb', 'mb', 'gb', 'tb', 'pb'];
        $result = @round($size / pow(1024, ($i = floor(log($size, 1024)))), 2) . ' ' . $unit[$i];
        $this->info('Memory Uses: ' . $title . ' : ' . $result);
    }

    private function enrollmentExpiryMigration(): void
    {
        $this->alert('Enrollment Expiry migration Started ');

        $enrollment = Enrollment::whereNotNull('batch_id')->where('type', '!=', Enrollment::PACKAGE_ENROLLMENT)->whereNull('enrollment_expire_at')->orderBy('id', 'DESC')->cursor();
        foreach($enrollment as $value){
            $course_expiry = $value->course->duration_days;
            if($course_expiry){
                $expiry_date = Carbon::make(
                    $value->enrollment_code_created_at
                )?->addDays($course_expiry);
    
                Enrollment::where('id', $value->id)->update([
                    'enrollment_expire_at' => $expiry_date
                ]);
            }
        }

        $this->alert('Enrollment Expiry migration ended ');
    }
}
