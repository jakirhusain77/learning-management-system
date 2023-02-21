<?php

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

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
    ): JsonResponse
    {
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
    ): JsonResponse
    {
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
