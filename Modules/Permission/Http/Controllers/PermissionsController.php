<?php

namespace Modules\Permission\Http\Controllers;

use App\Http\Controllers\Controller;
use DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Permission\Entities\Permission;
use Modules\Permission\Http\Resources\PermissionForRoleCreationResource;
use Modules\Permission\Http\Resources\PermissionResource;
use Modules\Permission\Repositories\Interfaces\PermissionRepositoryInterface;
use Modules\User\Repositories\Interfaces\UserRepositoryInterface;
use stdClass;

class PermissionsController extends Controller
{
    protected PermissionRepositoryInterface $permissionRepository;
    private UserRepositoryInterface $userRepo;

    /**
     * @param PermissionRepositoryInterface $permissionRepository
     * @param UserRepositoryInterface $userRepo
     */
    public function __construct(
        PermissionRepositoryInterface $permissionRepository,
        UserRepositoryInterface $userRepo
    ) {
        $this->permissionRepository = $permissionRepository;
        $this->userRepo = $userRepo;
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function index(): AnonymousResourceCollection
    {
        return PermissionResource::collection(
            $this->permissionRepository->all()
        );
    }

    /**
     * @return AnonymousResourceCollection
     */
    public function listForRoleCreation(): AnonymousResourceCollection
    {
        return PermissionForRoleCreationResource::collection(
            $this->permissionRepository->allPermissionsWhichAreOnlyParent()
        );
    }

    /**
     * @return JsonResponse
     */
    public function userPermissions($id=null)
    {
        if(empty($id)){
            $id = auth()->user()->id;
        }
        if (!($user = $this->userRepo->findById($id))) {
            return $this->apiResponse([], 'User Not Found', 'error', 404);
        }
        $permissions = $user->getAllPermissions();
        // $a = [];
        // foreach($permissions as $k){
        //     $a[] = $k->name;
        // }
        // return $a;
        $data = [];
        $result_object = new stdClass();
        // foreach($permissions as $val){
        //     if(!is_null($val->parent_id)){
        //         $result = Permission::where('id', $val->parent_id)->first();
        //         $result_object->{$result->name} = $val->name;
        //         $data[] = $val->name;
        //     }
        // }
        // return $result_object;
        // return $data;

        // foreach($permissions as $permission){
        //     // $data[] = $permission->name;
        //     if($permission->parent_id === NULL){
        //         $permis = Permission::where('parent_id', $permission->id)->get();
        //         $permission_value = [];
        //         foreach($permis as $value){
        //             array_push($permission_value, $value->name);
        //         }
        //         $result_object->{$permission->name} = $permission_value;
        //     }
        // }
        // return $this->apiResponse(['permissions' => $result_object]);

        // $permission_value = [];
        // return $permissions;
        foreach($permissions as $value){
            if($value->parent_id === NULL){
                $permis = Permission::where('parent_id', $value->id)->get();
                $permission_value = [];
                foreach($permis as $val){
                    array_push($permission_value, $val->name);
                }
                $result_object->{$value->name} = $permission_value;
            }
            else{
                $parent = Permission::where('id', $value->parent_id)->first();
                $permis = Permission::where('parent_id', $value->id)->get();

                $data = [];
                
                if(!property_exists($result_object, $parent->name)){
                    $result_object->{$parent->name} = [$value->name];
                } else{
                    // return $parent->name;
                    // return $result_object->{$parent->name};
                    if(in_array($value->name, $result_object->{$parent->name})){

                    } else{
                        array_push($result_object->{$parent->name}, $value->name);
                    }
                }
                // $data[] = $value->name;
            }
        }

        // check for lms
        if(!is_null(auth()->user()->edmingle_id)){
            $lms = 'lms';
            $result_object->{$lms} = [$lms];
        }
        $lms = 'test permission';
        $result_object->{$lms} = [$lms];
        return $result_object;
        return $this->apiResponse(['permissions' => $result_object]);
        return $result_object;
        return $data;



        foreach($permissions as $permission){
            // $data[] = $permission->name;
            if($permission->parent_id === NULL){
                $permis = Permission::where('parent_id', $permission->id)->get();
                $permission_value = [];
                foreach($permis as $value){
                    array_push($permission_value, $value->name);
                }
                $result_object->{$permission->name} = $permission_value;
            } else{
                $permission_name = strtok($permission->name, '.');
                if(!property_exists($result_object, $permission_name)){
                    $permis = Permission::where('id', $permission->parent_id)->first();
                    // $permis2 = DB::table('role_has_permissions')->where('permission_id', $permis->id)->first();
                    // $res = Permission::where('id', $permis2->permission_id)->first();
                    $permis2 = Permission::where('parent_id', $permission->parent_id)->get();
                    $permission_value = [];
                    // return $permis2;
                    // array_push($permission_value, $permis2->name);
                    foreach($permis2 as $value){
                        array_push($permission_value, $value->name);
                    }
                    $result_object->{$permis->name} = $permission_value;
                } else{
                    $permis = Permission::where('id', $permission->parent_id)->first();
                    // $permis2 = DB::table('role_has_permissions')->where('permission_id', $permis->id)->first();
                    $permis2 = Permission::where('parent_id', $permission->parent_id)->get();

                    $permission_value = [];
                    // array_push($permission_value, $permis2->name);
                    foreach($permis2 as $value){
                        array_push($permission_value, $value->name);
                    }
                    $result_object->{$permis->name} = $permission_value;
                }
                // $parent = Permission::where('name', 'like', 'users.%')->where('parent_id', '!=', null)->first();
                // return $parent;
                // $data[] = $parent->name;
                // $permis = Permission::where('parent_id', $parent->id)->get();
                // $permission_value = [];
                // foreach($permis as $value){
                //     array_push($permission_value, $value->name);
                // }
                // $result_object->{$permission->name} = $permission_value;
            }
        }
        return $result_object;
        return $this->apiResponse(['permissions' => $result_object]);

        // old code
        $permissions = $user->getAllPermissions()->map(function ($permission){
            return $permission->name;
        });
        return $this->apiResponse(['permissions' => $permissions]);
    }
}
