<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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
            return Carbon::make($slots->first()?->start_time)->format('H:i') .
                ' hrs - ' .
                Carbon::make($slots->last()?->end_time)->format('H:i') .
                ' hrs';
        } elseif (!is_null($range)) {
            return 'After ' .
                Carbon::make($range->range_time)->format('H') .
                ' hrs';
        }

        return null;
    }
}

if (!function_exists('getStudentWeeklyAvailability')) {
    function getStudentWeeklyAvailability(
        Collection $weekdayAvailability
    ): string {
        // return the all student week day availability with the time range
        return $weekdayAvailability
            ->unique('weekday_id')
            ->map(function ($item) {
                return Carbon::parse($item->weekDay->name)->format('D') .
                    ' After ' .
                    Carbon::parse($item->range->range_time)->format('h:i A');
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
