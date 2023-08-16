<?php

namespace Modules\Class\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Class\Entities\Classes;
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

    public function __construct(ClassRepositoryInterface $classRepo, $class_id, $date)
    {
        $this->classRepo = $classRepo;
        $this->class_id = $class_id;
        $this->date = $date;
    }

    /**
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return ClassParticipants::query()
            ->where('class_id', $this->class_id)
            ->where('classDate', $this->date)
            ->whereRelation(
                'classes',
                'status',
                Classes::ONN
            )
            ->when(
                !is_null(request('csat_filled_up')),
                fn (Builder $builder) => $builder->where(
                    'filled_up_csat',
                    request('csat_filled_up')
                )
            )
            ->when(
                !is_null(request('is_attended')),
                fn (Builder $builder) => $builder->where(
                    'is_attended',
                    request('is_attended')
                )
            )
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->whereRelation(
                            'student',
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->orWhereRelation(
                            'student',
                            'email',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->latest()
            ->get();
        // return $this->classRepo->allClassDetailsWithSearchWithOutPgination($this->class_id,$this->date);
    }

    public function headings(): array
    {
        return [
            'id',
            'Student Name',
            'Country Code',
            'phone',
            'Student email',
            'Status',
            'Join Time',
            'Duration',
            'CSAT Filled',
            'Class Date',
            'Student’s availability for taking calls'
        ];
    }

    public function map($class): array
    {
        // dd($class);
        return [
            $class->id,
            $class->student->full_name,
            $class->student->countryRelation?->phone_code,
            $class->student->phone,
            $class->student->email,
            $class->is_attended == ClassParticipants::ATTENDED ? 'Attended' : ($class->is_attended == ClassParticipants::PENDING ? 'Pending' : 'Absent'),
            $class->join_time,
            $class->duration,
            $class->filled_up_csat,
            $class->classDate,
            getStudentWeeklyAvailability($class->student->weekdayAvailability)
        ];
        
    }
}
