<?php

namespace Modules\StudentDashboardManagement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class JourneyStpesResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        // Check if $this is an array of steps
        if (is_array($this)) {
            // Map each step in the array to transform it
            return collect($this)->map(function ($step) {
                return $this->transformStep($step);
            })->toArray();
        }

        // If $this is a single step, transform it
        return $this->transformStep($this);
    }

    /**
     * Transform a single step
     * @param $step
     * @return array
     */
    private function transformStep($step): array
    {
        return array_merge(
            Arr::only($step, ['id', 'title', 'parent_id', 'sequence_id', 'image']),
            [
                'status' => $step['status'] == 1 ? 'Show' : 'Hide',
                'type' => $this->stepType($step['type'])
            ]
        );
    }

    /**
     * @param $type
     * @return string
     */
    public function stepType($type)
    {
        if ($type == 1) {
            return 'All';
        } elseif ($type == 2) {
            return 'Course';
        } elseif ($type == 3) {
            return 'Bootcamp';
        } elseif ($type == 4) {
            return 'Package';
        }
    }
}