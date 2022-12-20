<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\Forum\Http\Traits\VanillaForumTrait;
use Modules\Student\Entities\Student;

class UpdateStudentForumToken extends Command
{
    use VanillaForumTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'students:update-forum-token';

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
        $this->alert('Command started');
        $students = Student::query()
            ->whereNull('forum_id')
            ->whereNotNull('forum_access_token')
            ->get();

        $students->each(function ($student) {
            $request = $this->request(
                '/users/me',
                'get',
                $student->forum_access_token
            );

            if ($request->status() === 200) {
                $student->update(['forum_id' => $request->json()['userID']]);
            }
        });
        $this->alert('Command Completed');
        return 0;
    }
}
