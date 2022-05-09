<?php

namespace Modules\Class\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;

class ClassDetailsExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private ClassRepositoryInterface $classRepo;
    private $class_id;
    private $class_start;

    public function __construct(ClassRepositoryInterface $classRepo,$class_id,$class_start)
    {
        $this->classRepo = $classRepo;
        $this->class_id = $class_id;
        $this->class_start = $class_start;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->classRepo->allClassDetailsWithSearchWithOutPgination($this->class_id,$this->class_start);
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'student Email',
            
            'Created At'
           
        ];
    }

    public function map($class): array
    {   
        // $expert = $class->classExpert->map(fn($classExpert)=> $classExpert->only('expert_name'))->toArray();
        return [
            $class->classParticipants->map(fn($classParticipants)=> $classParticipants->student->full_name),
            $class->classParticipants->map(fn($classParticipants)=> $classParticipants->student->email),
            $class->classParticipants->map(fn($classParticipants)=> $classParticipants->duration),
            $class->classParticipants->map(fn($classParticipants)=> $classParticipants->join_time),
            $class->classParticipants->map(fn($classParticipants)=> $classParticipants->class_start),
        ];
    }
}
