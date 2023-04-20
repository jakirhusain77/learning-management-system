<?php

namespace Modules\PerformanceCoach\Http\Resources;

use App\Models\User;
use Carbon\CarbonInterval;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PerformanceCoachPastCallAnalyticsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            'columns' => $this->getColumns($request)
        ];
    }

    private function getColumns(Request $request)
    {
        $columns = [];
        $columns[] = [
            'columnName' => 'Performance Coach',
            'value' => $this->full_name,
            'scssClass' => 'col-12 col-md-3'
        ];

        $columns[] = [
            'columnName' => 'Status',
            'value' =>
                $this->status == User::USER_APPROVED ? 'Active' : 'Deactive',
            'scssClass' => 'col-6'
        ];

        // check if the request callType is equal to missed
        if ($request->callType === 'missed') {
            $columns[] = [
                'columnName' => 'Missed Calls',
                'value' => $this->missed_calls_count,
                'scssClass' => 'col-12 col-md-4'
            ];

            $columns[] = [
                'columnName' => 'Slipped Calls',
                'value' => $this->skipped_calls_count,
                'scssClass' => 'col-12 col-md-4'
            ];
        } else {
            // run a foreach loop on the performance coach categories which are in the request
            foreach (
                $request->performanceCoachCategories
                as $performanceCoachCategory
            ) {
                $columns[] = [
                    'columnName' => $performanceCoachCategory->name,
                    'value' => $this->calculateAverageCallDuration(
                        $performanceCoachCategory->id,
                        $this->pcAllocatedCalls
                    ),
                    'scssClass' =>
                        $performanceCoachCategory->classes_for_frontend
                ];
            }
            // add the total column
            $columns[] = [
                'columnName' => 'Total Time',
                'value' => CarbonInterval::minutes(
                    $this->pcAllocatedCalls->sum('call_duration')
                )
                    ->cascade()
                    ->format('%h hr %I min'),
                'scssClass' => 'col-12 col-md-2'
            ];
            // add the Total Calls Duration Average column check if the count is 0
            $columns[] = [
                'columnName' => 'Avg. Call Duration',
                'value' =>
                    $this->pcAllocatedCalls->count() === 0
                        ? '0'
                        : CarbonInterval::minutes(
                            $this->pcAllocatedCalls->sum('call_duration') /
                                $this->pcAllocatedCalls->count()
                        )
                            ->cascade()
                            ->format('%h hr %I min'),

                'scssClass' => 'col-12 col-md-4'
            ];
        }
        return $columns;
    }

    private function calculateAverageCallDuration(
        $performanceCoachCategoryId,
        $calls
    ): string {
        // get the count where the category id is equal to the performance coach category id
        // and then get the sum of call_duration column and divide it by the count
        $callsCount = $calls
            ->where('category_id', $performanceCoachCategoryId)
            ->count();

        if ($callsCount === 0) {
            return '0/0';
        }

        return $callsCount .
            '/' .
            //on show the number to 2 decimal places
            number_format(
                $calls
                    ->where('category_id', $performanceCoachCategoryId)
                    ->sum('call_duration') / $callsCount,
                2
            );
    }
}
