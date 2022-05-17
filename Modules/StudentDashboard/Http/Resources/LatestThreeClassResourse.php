<?php

namespace Modules\StudentDashboard\Http\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Modules\Class\Entities\ClassCourseMapping;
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
                    "class_id",
                    "occurrence_id",
                    "uuid",
                    "zoom_sync",
                    "job_id",
                    "manual_sync",

                ])
            ),
            'durations' => $this->getClassDetails($this->classes,'durations'),
            'className' => $this->getClassDetails($this->classes,'className'),    
            'zoom_join_url' => $this->getClassDetails($this->classes,'zoom_join_url'),
            'reading' => $this->getClassDetails($this->classes,'reading'),
            'course_name' => $this->getCourseName($this->classes),
            'topic_type' => $this->getTopicAndType($this->classes),

            
            

            // "class_details" =>$this->getClassDetails($this->classes)
        ];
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

        if($var == 'reading'){
            return $class->recommended_reading;
        }
    }

}
