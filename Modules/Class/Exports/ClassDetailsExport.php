<?php

namespace Modules\Class\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Class\Entities\ClassParticipants;
use Modules\Class\Repositories\Interfaces\ClassRepositoryInterface;

class ClassDetailsExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private ClassRepositoryInterface $classRepo;
    private $class_occurrence_id;

    public function __construct(ClassRepositoryInterface $classRepo,$class_occurrence_id)
    {
        $this->classRepo = $classRepo;
        $this->class_occurrence_id = $class_occurrence_id;
    }

    /**
     * 
     * @return Collection
     */
    public function collection(): Collection
    {   
        return $this->classRepo->allClassDetailsWithSearchWithOutPgination($this->class_occurrence_id);
    }

    public function headings(): array
    {
        return [
            'id',
            'Student Name',
            'Student email',
            'Status',
            'Join Time',
            'Duration',
            'CSAT Filled',
            'Class Date'
        ];
    }

    public function map($class): array
    {   
        return [
            $class->id,
            $class->student->full_name,
            $class->student->email,
            $class->is_attended == ClassParticipants::ATTENDED ? 'Attended' : ($class->is_attended == ClassParticipants::PENDING ? 'Pending' : 'Absent'),
            $class->join_time,
            $class->duration,
            $class->filled_up_csat,
            $class->classOccurranceDate->class_start
        ];
    }
}
