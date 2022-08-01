<?php

namespace Modules\Evaluator\Exports;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\Evaluator\Repositories\Interfaces\EvaluatorRepositoryInterface;

class EvaluatorExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    private EvaluatorRepositoryInterface $evaluatorRepo;

    public function __construct(EvaluatorRepositoryInterface $evaluatorRepo)
    {
        $this->evaluatorRepo = $evaluatorRepo;
    }

    /**
     * @return Collection
     */
    public function collection(): Collection
    {
        return User::query()
            ->when(
                !is_null(request('search')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->Where(
                            'full_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->OrWhere(
                            'first_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        )
                        ->Where(
                            'last_name',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                })
            )
            ->when(
                !is_null(request('evaluator_id')),
                fn(Builder $builder) => $builder->where(function ($query) {
                    $query->Where('id', request('evaluator_id'));
                })
            )
            ->when(
                !is_null(request('course_id')),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_results',
                    function ($query) {
                        $query->whereHas('student_assignment', function (
                            $query
                        ) {
                            $query->whereHas('enrollment', function ($query) {
                                $query->whereHas('course', function ($query) {
                                    $query->where(
                                        'id',
                                        '=',
                                        request('course_id')
                                    );
                                });
                            });
                        });
                    }
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn(Builder $builder) => $builder->whereHas(
                    'evaluator_results',
                    function ($query) {
                        $query->whereBetween('created_at', [
                            date(
                                'Y-m-d',
                                strtotime(
                                    '-' . request('current_date_range') . ' day'
                                )
                            ),
                            date('Y-m-d') . ' 23:59:59'
                        ]);
                    }
                )
            )
            ->when(
                request('date_from') && request('date_from') !== '',
                function (Builder $builder) {
                    $dateFrom = Carbon::make(request('date_from'));
                    if (request('date_to') && request('date_to') !== '') {
                        $dateTo = Carbon::make(request('date_to'));
                        return $builder->whereBetween('created_at', [
                            $dateFrom,
                            $dateTo?->addDays()
                        ]);
                    }

                    return $builder->where('created_at', '>', $dateFrom);
                }
            )
            ->when(
                request('date_to') &&
                    request('date_to') !== '' &&
                    !request('date_from'),
                fn(Builder $builder) => $builder->where(
                    'created_at',
                    '<',
                    Carbon::make(request('date_to'))?->addDays()
                )
            )
            ->when(
                !is_null(request('status')),
                fn(Builder $builder) => $builder->where(
                    'status',
                    request('status')
                )
            )
            ->with('roles')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'evaluator');
            })
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        return [
            'Evaluator Name',
            'Total Assignments',
            'Pending Assignments',
            'Backlog Assignments'
        ];
    }

    public function map($evaluator): array
    {
        // $data = [];
        // $reasons =$evaluatorCSAT->evaluatorCSATFormReasonMaping->map(fn($evaluatorCSATFormReasonMaping) => $evaluatorCSATFormReasonMaping->evaluatorCSATFormReason->question);
        // foreach($reasons as $reason){
        //     $data[] = $reason;
        // }
        // $data1 = implode(',', $data);

        return [
            $evaluator->full_name,
            count($evaluator->evaluator_results),
            count($evaluator->evaluator_results->where('is_email_sent', '=', 0)->whereBetween(
                'submitted_date', [
                    date(
                        'Y-m-d',
                        strtotime('-' . 7 . ' day')
                    ),
                    date('Y-m-d') . " 23:59:59"
                ]
            )),
            count($evaluator->evaluator_results->where(
                'submitted_date',
                '<=',
                date(
                    'Y-m-d',
                    strtotime(
                        '-' . 7 . ' day'
                    )
                ) . ' 23:59:59'
            )->where('is_email_sent', '=', 0))
            // $evaluatorCSAT->student->full_name,
            // $evaluatorCSAT->evaluator->full_name,
            // $evaluatorCSAT->rating,
            // $evaluatorCSAT->result->student_assignment->assignment->assignment_code,
            // $evaluatorCSAT->result->student_assignment->enrollment->course->course_name,
            // $evaluatorCSAT->result->student_assignment->enrollment->batch->batch_date,
            // $evaluatorCSAT->result->student_assignment->enrollment->package->name,
            // $evaluatorCSAT->comment,
            // $evaluatorCSAT->other_option,
            // $data1
        ];
    }
}
