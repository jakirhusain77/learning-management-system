<?php

namespace App\Console\Commands\LiveDbSeeding;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\Course\Entities\Course;
use Modules\Student\Entities\Student;

class UpdateLMSForStudent extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'student:update-lms-id';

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

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->updateStudentLMS();
    }

    public function updateStudentLMS()
    {
        $this->alert('Command Started');

        $id = 171; // ADD STUDENT ID HERE
        $fetch = Student::where('status', Student::ACTIVE)->where('id', $id)->get();
        //t($fetch,1);
        $i = 0;
        if ($fetch) {
            foreach ($fetch as $key => $val) {
                if ($val['email']) {
                    $curl = curl_init();

                    curl_setopt_array($curl, array(
                        CURLOPT_URL => 'https://lawsikho.edmingle.com/nuSource/api/v1/organization/students?search=' . $val['email'],
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'GET',
                        CURLOPT_HTTPHEADER => array(
                            'apikey: 18ceef4aeecf0e92333560b7394b358f',
                            'ORGID: 792'
                        ),
                    ));

                    $response = curl_exec($curl);

                    curl_close($curl);
                    $vals = (array)json_decode($response);
                    // dd($vals);
                    // t($vals, 1);
                    if ((array)$vals['students']) {
                        $details = (array)$vals['students'][0];
                        // t($details['user_id'],1);
                        // t($vals,1);

                        $detailss = (array)$vals['page_context'];
                        if ($detailss['total_rows'] != '0') {
                            // $val->update([
                            //     'lms_id' => $details['user_id']
                            // ]);
                            // $this->students_model->edit(['lms_id' => $details['user_id']], $val['id']);
                        }
                    }
                }
                $i++;
                echo $i . "\n";
            }
        }

        $this->alert('Command Ended');
    }
}
