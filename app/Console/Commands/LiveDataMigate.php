<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Config;
use DB;
use App\Models\User;
use Modules\Role\Entities\Role;
use Modules\CourseCategory\Entities\CourseCategory;

class LiveDataMigate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'data:migrate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is for data migrate from oler version Assignment Portal';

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
        
        // Set Database Connection
        $oldDBConnection = config('database.connections.mysql');

        $oldDBConnection['database']='assignment_portal_30_march';
        $oldDBConnection['host']='assignment_portal_30_march';
        $oldDBConnection['username']='assignment_portal_30_march';
        $oldDBConnection['password']='assignment_portal_30_march';
        Config::set('database.connections.assignment_Potal_CI',$oldDBConnection);

        // User Role
        self::migrateUserRole();
        // User table Migration
        self::migrateUser();

        //Migrate Course Category
        self::courseCategoryMigrate();
    
        return 0;
    }

    public function migrateUserRole()
    {
        echo "User Category/Role Started \n";
        $roles = DB::connection('assignment_Potal_CI')->select("select * from tbl_user_category ORDER BY id ASC");
        foreach($roles as $role){
            try {
                Role::create([
                    'id'=>$role->id,
                    'name'=> $role->name,
                    'guard_name'=> 'sanctum',
                    'status'=> 1,
                    'created_at'=> date("Y-m-d H:i:s"),
                    'created_by'=>1
                ]);
            } catch (Exception $e) {
                print_r($e);
            } catch(\Illuminate\Database\QueryException $e) {
                echo json_encode($e->errorInfo) ."\n";
            }    
        }
        echo "User Category/Role ended \n";
    }

    public static function migrateUser()
    {
        // User table Migration
        echo "User Table Migration Started \n";
        $users = DB::connection('assignment_Potal_CI')->select("select * from tbl_users ORDER BY id ASC");
        foreach($users as $user){
            try {
                    $userExplodedNames = explode(" ",$user->full_name);
                    $createdUser = User::create([
                        'id' =>$user->id,
                        'title' =>'',
                        'first_name' => count($userExplodedNames) > 1 ? $userExplodedNames[0] : $user->full_name,
                        'last_name' => count($userExplodedNames) > 1 ? str_replace($userExplodedNames[0] , '' , $user->full_name) : '',
                        'full_name'=> $user->full_name,
                        'email' => $user->email,
                        'calendly_link'=>$user->calendly_link == '' ? NULL : $user->calendly_link,
                        'country_id'=>'91',
                        'phone'=> $user->phone,
                        'status'=> ($user->status == 'A') ? 2 : (($user->status == 'P') ? 1 : 3),
                        'kanboard_id' =>$user->kanboard_id,
                        'forum_text'=>$user->forum_token,
                        'forum_token_time'=> $user->forum_token_insert == '0000-00-00' ? NULL : $user->forum_token_insert,
                        'password'=>$user->password,
                    ]);   
                    $createdUser->assignRole($user->category_id);
            } catch (Exception $e) {
                print_r($e);
            } catch(\Illuminate\Database\QueryException $e) {
                echo json_encode($e->errorInfo) ."\n";
            }
        }
        echo "User Table Migration End \n";
    }

    public function courseCategoryMigrate()
    {
        echo "Course Category Started \n";
        $courseCategories = DB::connection('assignment_Potal_CI')->select("select * from tbl_course_category ORDER BY id ASC");

        CourseCategory::create([
            'parent_id'=> null,
            'category_name'=> "Bootcamp Written Assignment",
            'status'=> 1,
            'created_by'=>1
        ]);
        foreach($courseCategories as $category){
            try {
                CourseCategory::create([
                    'parent_id'=> $category->id_parent,
                    'category_name'=> $category->category_name,
                    'status'=> $category->status== 'A' ? 1 : ($category->status== 'D' ? 3 : 2),
                    'created_by'=>1
                ]);
            } catch (Exception $e) {
                print_r($e);
            } catch(\Illuminate\Database\QueryException $e) {
                echo json_encode($e->errorInfo) ."\n";
            }  
        }  
        echo "Course Category ended \n";

    }
}
