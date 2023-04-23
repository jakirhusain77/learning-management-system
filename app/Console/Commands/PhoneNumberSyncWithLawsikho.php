<?php

namespace App\Console\Commands;

use DB;
use Illuminate\Console\Command;
use Modules\Student\Entities\Student;

class PhoneNumberSyncWithLawsikho extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'phonenumber:syncwithlawsikho';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command for phone number update with Lawsikho';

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
    public function handle()
    {
        // Just for Command Line so we can understand command started or not
        $this->alert('Command Started');

        /**
         *  Main Block for Process with Assignment Portal and Lawsikho
         *
         */

        // Step 1: Get all phone number null student from Assignment Portal
        $students =  Student::query()
                     ->select(['id','full_name','email'])
                     ->where('phone', '')->get();

        $this->alert("Total Student". count($students));

        foreach ($students as  $student) {
            echo "\n".$studentEmail = trim($student->email);

            // Step 2: Check from Lawsikho is there any phone number in user table or not
            $stagingStudent = DB::connection('sql_migration')
                            ->table('tbl_user')->select('*')->where('emailreg', $studentEmail)->first();

            $newPhoneNumber = '';
            if($stagingStudent) {
                $newPhoneNumber = $stagingStudent->country_code . $stagingStudent->noreg;
            } else {
                // If No then check from Order Table is there any record
                $stagingOrderStudent = DB::connection('sql_migration')
                            ->table('tbl_orders')->select('*')->where('email', $studentEmail)->first();
                if($stagingOrderStudent) {
                    $newPhoneNumber = $stagingOrderStudent->country_code . $stagingOrderStudent->phone_no;
                }
            }

            // Replace + character
            $newPhoneNumber = str_replace("+", '', $newPhoneNumber);

            // Step 3: Update Student
            // Student::where('id', $student->id)->update([
            //     'phone' => $newPhoneNumber
            // ]);

        }

        // Just for Command Line so we can understand command completed
        $this->alert('Command Ended');

        return 0;
    }
}
