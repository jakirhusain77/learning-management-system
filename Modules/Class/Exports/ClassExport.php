<?php

namespace Modules\Class\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;

class ClassExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private ClassRepositoryInterface $classRepo;

    public function __construct(ClassRepositoryInterface $classRepo)
    {
        $this->classRepo = $classRepo;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->classRepo->allWithSearchWithOutPgination();
    }

    public function headings(): array
    {
        return [
            'Class Name',
            'Course Batch',
            'Expert',
            'Host',
            'Type',
            'Topic',
            'Start Times',
            'Created At'
           
        ];
    }

    public function map($occurrence): array
    {   
        $courseBatch = '';
        $experts = [];
        $hosts = [];
        $topics = [];
        $types = [];
        $class_starts = [];
        $course =$occurrence->classes->classCourse->map(fn($classCourse) => $classCourse->course->course_name)->toArray();
        $batch =$occurrence->classes->classCourse->map(fn($classCourse) =>  $classCourse->classCourseBatch->map(fn($classCourseBatch) => $classCourseBatch->batch->batch_date))->toArray();
        
        foreach($course as $key => $val){
            $courseBatch .= $val;
            $courseBatch .= " (";
            foreach($batch[$key] as $bat){
                $courseBatch .= $bat.", ";
            }
            $courseBatch = substr($courseBatch,0,-2);
            $courseBatch .= "), ";
        }
        $courseBatch = substr($courseBatch,0,-2);

        $expert = $occurrence->classes->classExpert->map(fn($classExpert)=> $classExpert->only('expert_name'))->toArray();
        foreach($expert as $val){
            $experts[] = $val['expert_name'];
        }
        $experts = implode(',',$experts);

        $host = $occurrence->classes->classHost->map(fn($classHost)=> $classHost->only('host_name'))->toArray();
        foreach($host as $val){
            $hosts[] = $val['host_name'];
        }
        $hosts = implode(',',$hosts);

        $topicType = $occurrence->classes->classTopicAndType->map(fn($classTopicAndType)=> $classTopicAndType->only('type','topic'))->toArray();
        foreach($topicType as $val){
            $topics[] = $val['topic'];
            $types[] = $val['type'];
        }
        $topics = implode(',',$topics);
        $types = implode(',',$types);

        $class_start = $occurrence->classes->classOccurranceDate->map(fn($classOccurranceDate)=> $classOccurranceDate->only('class_start'))->toArray();
        foreach($class_start as $val){
            $class_starts[] = $val['class_start'];
        }
        $class_starts = implode(',',$class_starts);

        
        return [
            $occurrence->classes->class_name,
            $courseBatch,
            $experts,
            $hosts,
            $types,
            $topics,
            $class_start,
            $occurrence->classes->created_at,

        ];
    }
}
