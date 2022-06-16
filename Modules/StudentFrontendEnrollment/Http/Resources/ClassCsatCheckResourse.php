<?php

namespace Modules\StudentFrontendEnrollment\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use JsonSerializable;
use Modules\Course\Entities\Course;
use Modules\Package\Entities\Package;

class ClassCsatCheckResourse extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array|Arrayable|JsonSerializable
     */
    public function toArray($request)
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    // 'created_at',
                    'updated_at',
                    "id",
                    "class_name",
                    "duration",
                    "recommended_reading",
                    "status",
                    "zoom_id",
                    "zoom_uuid",
                    "zoom_start_url",
                    "zoom_join_url",
                    "zoom_password",
                    "schedule_changed",
                    "zoom_host_video",
                    "zoom_mute_upon_entry",
                    "zoom_auto_recording",
                    "zoom_account",
                    "RecurrenceData",
                    "created_by",
                    "updated_by",
                ])
            ),

            // 'fullname' => ,
            // 'student_email' => ,
            'class_id' => $this->id, 
            'className'=> $this->class_name,
            'expertName'=> $this->expertNames($this->classExpert) ,
            'hostName' => $this->hostNames($this->classHost),
            // 'class_mapping_id' =>  ,
            'course_names' => $this->courseName($this->classCourse),
            'pkg_names' => $this->pkgName($this->classPackage)

        ];
    }

    private function expertNames($experts){
        $data = null;
        if($experts){
            foreach($experts as $val){
                $data .= $val['expert_name'].', ';
            }
            $data = substr($data,0,-2);
            return $data;
        }
        return $data;
    }

    private function hostNames($hosts){
        $data = null;
        if($hosts){
            foreach($hosts as $val){
                $data .= $val['host_name'].', ';
            }
            $data = substr($data,0,-2);
            return $data;
        }
        return $data;
    }

    private function courseName($courses){
        $data = null;
        if($courses){
            foreach($courses as $val){
                $course = Course::find($val['course_id']);

                $data .= $course['course_name'].', ';
            }
            $data = substr($data,0,-2);
            return $data;
        }
        return $data;
    }

    private function pkgName($pkgs){
        $data = null;
        if($pkgs){
            foreach($pkgs as $val){
                $pkg = Package::find($val['package_id']);

                $data .= $pkg['name'].', ';
            }
            $data = substr($data,0,-2);
            return $data;
        }
        return $data;
    }
}
