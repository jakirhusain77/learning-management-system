<?php

namespace Modules\Class\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

class ClassReportOccurrenceDataResource extends JsonResource
{
    /**
     * @param Request $request
     * @return array
     */
    public function toArray($request): array
    {
        return [
            $this->merge(
                Arr::except(parent::toArray($request), ['updated_at'])
            ),

            'sync_flag' => $this->getFlagValue(
                $this->class_start,
                $this->classes->duration,
                $this->manual_sync,
                $this->zoom_sync
            )
        ];
    }

    private function getFlagValue(
        $class_start,
        $duration,
        $manual_sync,
        $zoom_sync
    ) {
        if ($zoom_sync == 'success') {
            return $zoom_sync;
        }

        if ($zoom_sync == 'pending') {
            if (!$manual_sync) {
                $duration += 15;
                $testTime = date(
                    'Y-m-d H:i:s',
                    strtotime(
                        '+' . $duration . ' minutes',
                        strtotime($class_start)
                    )
                );
                if ($testTime > $class_start) {
                    return 'show';
                } else {
                    return 'hide';
                }
            }
            return 'Still in queue, Please Check After sometime';
        }
    }
}
