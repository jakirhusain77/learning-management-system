<?php

namespace Modules\EvaluatorCSAT\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\EvaluatorCSAT\Entities\EvaluatorCSATForm;
use Modules\EvaluatorCSAT\Repositories\Interfaces\EvaluatorCSATFormRepositoryInterface;

class EvaluatorCSATExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private EvaluatorCSATFormRepositoryInterface $evaluatorCSATRepo;

    public function __construct(EvaluatorCSATFormRepositoryInterface $evaluatorCSATRepo)
    {
        $this->evaluatorCSATRepo = $evaluatorCSATRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return $this->evaluatorCSATRepo->allWithSearchWithOutPagination(
            relations: ['student']
        );
    }

    public function headings(): array
    {
        return [
            'Id',
            'Student Name',
        ];
    }

    public function map($evaluatorCSAT): array
    {
        return [
            $evaluatorCSAT->student->full_name,
            $evaluatorCSAT->student->full_name,
        ];
    }
}
