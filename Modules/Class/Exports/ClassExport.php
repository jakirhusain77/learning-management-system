<?php

namespace Modules\Class\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Class\Entities\ClassOccurranceDate;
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
        return ClassOccurranceDate::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'classes',
                            'class_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classExpert',
                                'expert_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classHost',
                                'host_name',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereRelation(
                                'classTopicAndType',
                                'topic',
                                'LIKE',
                                '%' . request('search') . '%'
                            )
                        )
                        ->orWhereHas(
                            'classes',
                            fn(Builder $builder) => $builder->whereHas(
                                'classCourse',
                                fn(Builder $builder) => $builder->whereRelation(
                                    'course',
                                    'course_name',
                                    'LIKE',
                                    '%' . request('search') . '%'
                                )
                            )
                        );
                })
            )
            ->when(
                !is_null(request('min_date')) && !is_null(request('max_date')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->whereBetween(
                        'created_at', [
                            date('Y-m-d', strtotime(request('min_date'))) . ' 00:00:00',
                            date('Y-m-d', strtotime(request('max_date'))) . ' 23:59:59'
                        ]
                    )
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->where(
                        'status',
                        request('status')
                    )
                )
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classCourse',
                        fn(Builder $builder) => $builder->whereRelation(
                            'course',
                            'id',
                            request('course_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('package_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $builder) => $builder->WhereHas(
                        'classPackage',
                        fn(Builder $builder) => $builder->whereRelation(
                            'package',
                            'id',
                            request('package_id')
                        )
                    )
                )
            )
            ->when(
                !is_null(request('batch_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'classes',
                    fn(Builder $query) => $query->whereHas(
                        'classCourse',
                        function (Builder $query) {
                            $query->whereHas('classCourseBatch', function (
                                Builder $query
                            ) {
                                $query->whereHas(
                                    'batch',
                                    fn(Builder $query) => $query->where(
                                        'id',
                                        request('batch_id')
                                    )
                                );
                            });
                        }
                    )
                )
            )
            ->when(
                !is_null(request('class_time')) && request('class_time') == 'F',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '>=',
                    date('Y-m-d H:i:s')
                )
            )
            ->when(
                !is_null(request('class_time')) && request('class_time') == 'P',
                fn(Builder $builder) => $builder->where(
                    'class_start',
                    '<=',
                    date('Y-m-d H:i:s')
                )
            )
            ->orderBy('class_start','DESC')
            ->latest()
            ->get();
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
