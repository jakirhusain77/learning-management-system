<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Class\Entities\ClassCourseMapping;
use Modules\Class\Entities\ClassExpert;
use Modules\Class\Entities\ClassHost;
use Modules\Class\Entities\ClassTopicAndType;
use Modules\Class\Http\Resources\ClassResource;
use Modules\Course\Entities\Course;

class LatestThreeClassResourse extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request)
    {
        date_default_timezone_set('Asia/Kolkata');
        return [
            $this->merge(
                Arr::except(parent::toArray($request), [
                    'created_at',
                    'updated_at',
                    "occurrence_id",
                    "uuid",
                    "zoom_sync",
                    "job_id",
                    "manual_sync",

                ])
            ),
            'durations' => $this->getClassDetails($this->classes,'durations'),
            'className' => $this->getClassDetails($this->classes,'className'),    
            'zoom_account' => $this->getClassDetails($this->classes, 'zomm_account'),
            'zoom_auto_recording' => $this->getClassDetails($this->classes, 'zoom_auto_recording'),
            'zoom_host_video' => $this->getClassDetails($this->classes, 'zoom_host_video'),
            'zoom_id' => $this->getClassDetails($this->classes,'zoom_id'),
            'zoom_join_url' => $this->getClassDetails($this->classes,'zoom_join_url'),
            'zoom_mute_upon_entry' => $this->getClassDetails($this->classes, 'zoom_mute_upon_entry'),
            'zoom_password' => $this->getClassDetails($this->classes, 'zoom_password'),
            'zoom_start_url' => $this->getClassDetails($this->classes, 'zoom_start_url'),
            'zoom_uuid' => $this->getClassDetails($this->classes, 'zoom_uuid'),
            'RecurrenceData' => $this->getClassDetails($this->classes, 'RecurrenceData'),
            'created_by' => $this->getClassDetails($this->classes, 'created_by'),
            'reading' => $this->getClassDetails($this->classes,'reading'),
            'status' => $this->getClassDetails($this->classes,'status'),
            'course_name' => $this->getCourseName($this->classes),
            'topic_type' => $this->getTopicAndType($this->classes),
            'expertEmail' => $this->getExperts($this->classes, 'email'),
            'expertName' => $this->getExperts($this->classes, 'name'),
            'experts' => $this->getExperts($this->classes, 'experts'),
            'hostName' => $this->getHosts($this->classes, 'name'),
            'hostEmail' => $this->getHosts($this->classes, 'email'),
            'topic' => $this->getTopic($this->classes, 'topic'),
            'topic_type' => $this->getTopic($this->classes, 'topic_type'),

            
            

            // "class_details" =>$this->getClassDetails($this->classes)
        ];
    }

    private function getTopic($class, $var){
        $topics = ClassTopicAndType::query()
                ->where('class_id', $class->id)
                ->get(['type', 'topic'])->toArray();
        if($var == 'topic'){
            $string ='';
            foreach($topics as $val){
                $string .= $val['topic']. ",";
            }
        }
        if($var == 'topic_type'){
            $string ='';
            foreach($topics as $val){
                $string .= $val['type']. ",";
            }
        }
        return substr($string,0,-1);
    }

    private function getHosts($class, $var){
        $hosts = ClassHost::query()
                ->where('class_id', $class->id)
                ->get(['host_name', 'host_email'])->toArray();
        if($var == 'name'){
            $string ='';
            foreach($hosts as $val){
                $string .= $val['host_name']. ",";
            }
        }
        if($var == 'email'){
            $string ='';
            foreach($hosts as $val){
                $string .= $val['host_email']. ",";
            }
        }
        return substr($string,0,-1);
    }

    private function getExperts($class, $var){
        $experts = ClassExpert::query()
                ->where('class_id', $class->id)
                ->get(['expert_name', 'expert_email'])->toArray();
        if($var == 'experts'){
            return $experts;
        }
        if($var == 'email'){
            $string ='';
            foreach($experts as $val){
                $string .= $val['expert_email']. ",";
            }
        }
        if($var == 'name'){
            $string ='';
            foreach($experts as $val){
                $string .= $val['expert_name']. ",";
            }
        }
       return substr($string,0,-1);      
    }

    private function getClassDetails ($class,$var){
        if($var == 'durations'){
            return $class->duration;
        }
        if($var == 'className'){
            return $class->class_name;
        }
        if($var == 'zoom_join_url'){
            return $class->zoom_join_url;
        }
        if($var == 'zoom_account'){
            return $class->zoom_account;
        }
        if($var == 'zoom_auto_recording'){
            return $class->zoom_auto_recording;
        }
        if($var == 'zoom_host_video'){
            return $class->zoom_host_video;
        }
        if($var == 'zoom_id'){
            return $class->zoom_id;
        }
        if($var == 'zoom_mute_upon_entry'){
            return $class->zoom_mute_upon_entry;
        }
        if($var == 'zoom_password'){
            return $class->zoom_password;
        }
        if($var == 'zoom_start_url'){
            return $class->zoom_start_url;
        }
        if($var == 'zoom_uuid'){
            return $class->zoom_uuid;
        }
        if($var == 'RecurrenceData'){
            return $class->RecurrenceData;
        }
        if($var == 'created_by'){
            return $class->created_by;
        }
        if($var == 'status'){
            return $class->status;
        }

        if($var == 'reading'){
            return $class->recommended_reading;
        }
    }

    private function getCourseName($class){

        $datas = Course::query()
            ->whereRelation('classCourseMapping',
                    fn(Builder $builder) => $builder->where(
                        'class_id',
                        $class->id
                )
            )
            ->get('course_name')->toArray();
        $string ='';
        foreach($datas as $val){
            $string .= $val['course_name']. ",";
        }
       return substr($string,0,-1);        
    }

    private function getTopicAndType($class){

        $datas = ClassTopicAndType::query()
                    ->where(
                        'class_id',
                        $class->id
                    )
                    ->get()->toArray();
        $string ='';
        foreach($datas as $val){
            $string .= $val['topic']. "(".$val['type']."),";
        }
       return substr($string,0,-1);        
    }

    

}
