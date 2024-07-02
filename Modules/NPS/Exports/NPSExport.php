<?php

namespace Modules\NPS\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Modules\NPS\Entities\NPSForm;
use Modules\NPS\Entities\NPSFormReason;
use Modules\NPS\Entities\NPSFormV2;
use Modules\NPS\Repositories\Interfaces\NPSFormRepositoryInterface;

class NPSExport implements
    FromCollection,
    ShouldAutoSize,
    WithMapping,
    WithHeadings
{
    use Exportable;

    public function __construct()
    {

    }

    /**
     *
     * @return Collection
     */
    public function collection(): Collection
    {
        return NPSFormV2::query()
        ->with([
            'student' => function ($query) {
                $query->with(['enrollments' => function ($query) {
                    $query->where('status', 1)
                        ->with(['course:id,course_name', 'bootcamp:id,name', 'package:id,name']);
                }]);
            },
            ])
            ->when(
                !is_null(request('search')),
                fn (Builder $builder) => $builder->where(function ($query) {
                    $query
                        ->WhereRelation(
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
                        )
                        ->orWhereRelation(
                            'student',
                            'phone',
                            'LIKE',
                            '%' . request('search') . '%'
                        );
                        // ->orWhereRelation(
                        //     'course',
                        //     'course_name',
                        //     'LIKE',
                        //     '%' . request('search') . '%'
                        // )
                        // ->orWhereRelation(
                        //     'batch',
                        //     'batch_date',
                        //     'LIKE',
                        //     '%' . request('search') . '%'
                        // );
                })
            )
            ->when(
                !is_null(request('reasons')),
                fn (Builder $builder) => $builder->where(
                    'reason',
                    request('reasons')
                )
            )
            ->when(
                !is_null(request('has_reason')),
                fn (Builder $builder) => $builder->where(
                    'reason',
                    '=',
                    'Y'
                    // request('reasons')
                )
            )
            ->when(
                !is_null(request('up_rating')) && !is_null(request('down_rating')),
                fn (Builder $builder) => $builder->whereBetween(
                    'rating',
                    [
                        request('down_rating'),
                        request('up_rating')
                    ]
                )
            )
            ->when(
                !is_null(request('historical_date_range')),
                fn (Builder $builder) => $builder->where(
                    'created_at',
                    '<=',
                    date(
                        'Y-m-d',
                        strtotime(
                            '-' . request('historical_date_range') . ' day'
                        )
                    ) . ' 23:59:59'
                )
            )
            ->when(
                !is_null(request('current_date_range')),
                fn (Builder $builder) => $builder->whereBetween('created_at', [
                    date(
                        'Y-m-d',
                        strtotime('-' . request('current_date_range') . ' day')
                    ),
                    date('Y-m-d') . " 23:59:59"
                ])
            )
            // ->when(
            //     !is_null(request('course_batch_id')),
            //     fn (Builder $builder) => $builder->whereIn(
            //         'batch_id',
            //         request('course_batch_id')
            //     )
            // )
            // ->when(
            //     !is_null(request('course_id')),
            //     fn (Builder $builder) => $builder->whereIn(
            //         'course_id',
            //         request('course_id')
            //     )
            // )
            ->when(
                !is_null(request('reason_id')),
                fn (Builder $builder) => $builder->whereRelation(
                    'NPSFormReasonsMapping',
                    fn (Builder $builder) => $builder->whereIn(
                        'reason_id',
                        request('reason_id')
                    )
                )
            )
            ->when(
                !is_null(request('liked')),
                function (Builder $builder) {
                    $builder->whereHas('NPSFormReasonsMappingV2', function ($query) {
                        if (!is_null(request('liked'))) {
                            $likedIds = NPSFormReason::where('parent_id', NPSFormReason::LikeQuestionId)
                                ->whereIn('question', request('liked'))
                                ->pluck('id');
                            $query->whereIn('reason_id', $likedIds);
                        }                
                    });
                }
            )  
            ->when(
                !is_null(request('disliked')),
                function (Builder $builder) {
                    $builder->whereHas('NPSFormReasonsMappingV2', function ($query) {
                        if (!is_null(request('disliked'))) {
                            $dislikedIds = NPSFormReason::where('parent_id', NPSFormReason::DisLikeQuestionId)
                                ->whereIn('question', request('disliked'))
                                ->pluck('id');
                            $query->whereIn('reason_id', $dislikedIds);
                        }                
                    });
                }
            )
            ->when(
                !is_null(request('nps_type_id')),
                fn(Builder $builder) => $builder->whereRelation(
                    'NPSFormReasonsMappingV2',
                    fn(Builder $builder) => $builder->whereIn(
                        'survey_type',
                        request('nps_type_id')
                    )
                )
            )
            ->latest()
            ->get();
    }

    public function headings(): array
    {
        return [
            'Student Name',
            'Student Email',
            'Student Phone',
            'Country Code',
            'Survey Type',
            'Rating',
            'Experience',
            'Suggestion',
            'Courses',
            'Bootcamps',
            'Packages',
            'What features do you value most in our products and service',
            'What features do you value least in our products and service',
            'Created Date',
            'Student’s availability for taking calls'
        ];
    }

    public function map($nps): array
    {
        $courses = [];
        $bootcamps = [];
        $packages = [];

    foreach ($nps->student?->enrollments as $enrollment) {
        if ($enrollment->bootcamp_name === null && $enrollment->package_id === null) {
            $courses[] = $enrollment->course->course_name;
        } elseif ($enrollment->bootcamp_id !== null && $enrollment->package_id === null) {
            $bootcamps[] = $enrollment->bootcamp->name;
        } elseif ($enrollment->package_id !== null) {
            $packages[] = $enrollment->package->name;
        }
    }

    $uniqueCourses = implode(',', array_unique($courses));
    $uniqueBootcamps = implode(',', array_unique($bootcamps));
    $uniquePackages = implode(',', array_unique($packages));

        $data = [];
        $reasons = $nps->NPSFormReasonsMappingV2
        ->groupBy('reason_parent_id')
        ->map(function ($groupedReasons) {
            return $groupedReasons->map(function ($reason) {
                return $reason->NPSFormReason->question;
            });
        });   
        

        $groupData = [
            'like' => '',
            'dislike' => '',
        ];

        foreach ($reasons as $parentReasonId => $groupedReasons) {
            $groupData[$parentReasonId === NPSFormReason::LikeQuestionId 
            ? 'like' : 'dislike'] = implode(',', $groupedReasons->toArray());
        }
        
        return [
            $nps->student->full_name,
            $nps->student->email,
            $nps->student->phone,
            $nps->student?->countryRelation?->phone_code,
            $nps->survey_type,
            $nps->rating,
            $nps->experience,
            $nps->suggestions,
            $uniqueCourses,
            $uniqueBootcamps,
            $uniquePackages,
            $groupData['like'],
            $groupData['dislike'],
            $nps->created_at,
            getStudentWeeklyAvailability($nps->student->weekdayAvailability)
        ];
    }
}
