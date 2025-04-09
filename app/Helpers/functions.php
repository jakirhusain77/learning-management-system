<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Enrollment\Entities\Enrollment;

if (!function_exists('apiResponse')) {
    /**
     * @param $data
     * @param string $message
     * @param string $status
     * @param int $statusCode
     * @return JsonResponse
     */
    function apiResponse(
        $data,
        string $message = 'Success',
        string $status = 'success',
        int $statusCode = 200
    ): JsonResponse {
        $response = [
            'data' => $data,
            'message' => $message,
            'status' => $status
        ];

        return response()->json($response, $statusCode);
    }
}

if (!function_exists('studentApiResponse')) {
    /**
     * @param $data
     * @param string|null $error
     * @param int $status
     * @return JsonResponse
     */
    function studentApiResponse(
        $data,
        string $error = null,
        int $status = 1
    ): JsonResponse {
        $response = [
            'status' => $status,
            'data' => $data,
            'error' => $error
        ];

        return response()->json($response);
    }
}

if (!function_exists('calculateThePercentage')) {
    /**
     * @param $total
     * @param $value
     * @return float|int
     */
    function calculateThePercentage($total, $value): float|int
    {
        if ($total <= 0) {
            return 0;
        }

        return round(($value / $total) * 100, 2);
    }
}

if (!function_exists('rangeForPagination')) {
    /**
     * @param LengthAwarePaginator $data
     * @return array
     */
    function rangeForPagination(LengthAwarePaginator $data): array
    {
        return [
            'from' => $data->firstItem() ?? 0,
            'to' => $data->lastItem() ?? 0,
            'total' => $data->total()
        ];
    }
}

if (!function_exists('getBookingTime')) {
    function getBookingTime($slots, $range): ?string
    {
        if (!is_null($slots) && $slots->count() > 0) {
            return Carbon::make($slots->first()?->start_time)->format('h:i A') .
                ' IST - ' .
                Carbon::make($slots->last()?->end_time)->format('h:i A') .
                ' IST';
        } elseif (!is_null($range)) {
            return 'After ' . Carbon::make($range->range_time)->format('H');
        }

        return null;
    }
}

if (!function_exists('getStudentWeeklyAvailability')) {
    function getStudentWeeklyAvailability(
        Collection $weekdayAvailability
        ): string {
            return $weekdayAvailability
                ->map(function ($item) {
                    $timeZone = $item->timezone ?? 'Asia/Kolkata';
                    
                    // Get timezone abbreviation
                    $timezone = new DateTimeZone($timeZone);
                    $timezoneAbbr = (new DateTime('now', $timezone))->format('T');
        
                    return Carbon::parse($item->weekDay->name)->format('D') .
                        ' Between ' .
                        Carbon::parse($item->start_time)->format('h:i A') .
                        ' and ' .
                        Carbon::parse($item->end_time)->format('h:i A') .
                        ' ' . $timezoneAbbr;  // Add timezone abbreviation
                })
                ->implode('; ');
        }
}

if (!function_exists('formatDiffInDays')) {
    // make a function that will check if the $diffInDays value is 0 then it will return 1
    function formatDiffInDays($diffInDays): int
    {
        if ($diffInDays == 0) {
            return 1;
        }
        return $diffInDays;
    }
}

if (!function_exists('getEdmingleMessasge')) {
    function getEdmingleMessasge($string) {
        $start = strpos($string, '{');
        $end = strrpos($string, '}');
        
        if ($start !== false && $end !== false && $end > $start) {
            $substring = substr($string, $start, $end - $start+1);
            $messageArray = json_decode($substring);
            if($messageArray) {
                return str_replace(['param','_'] 
                                    ,['parameter',' '], 
                                    $messageArray->message);
            }
            return $substring;
        }
        return false; // Return false if the substring cannot be found
    }
}

if(!function_exists('countBatchStudents')) {
    function countBatchStudents($batchId, $courseId) {
        return Enrollment::where('batch_id', $batchId)
              ->where('course_id', $courseId)
              ->where('status', 1)
              ->groupBy('student_id')
              ->get()
              ->count();
    }
}