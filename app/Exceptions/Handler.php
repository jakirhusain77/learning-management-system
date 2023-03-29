<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = []; //

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation'
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            if (app()->environment('production')) {
                Integration::captureUnhandledException($e);
            }
        });
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param Request $request
     * @param Throwable $exception
     * @return JsonResponse|\Illuminate\Http\Response|Response
     * @throws Throwable
     */
    public function render($request, Throwable $exception)
    {
        if ($exception instanceof NotFoundHttpException) {
            $response = [
                'status' => 'error',
                'message' => 'Url Not Found!',
                'data' => []
            ];
            return response()->json($response, 404);
        }

        if ($exception instanceof HttpException) {
            $response = [
                'status' => 'error',
                'message' => $exception->getMessage(),
                'data' => []
            ];
            return response()->json($response, $exception->getStatusCode());
        }

        if ($exception instanceof ValidationException) {
            $response = [
                'status' => 'error',
                'message' => implode(
                    ',',
                    collect($exception->errors())
                        ->flatten()
                        ->toArray()
                ),
                'data' => [
                    'errors' => $exception->errors()
                ]
            ];

            return response()->json($response, 422);
        }
        if ($exception instanceof ModelNotFoundException) {
            $response = [
                'status' => 'error',
                'message' => 'Resource Not Found',
                'data' => []
            ];

            return response()->json($response, 404);
        }

        if (
            $exception instanceof AuthenticationException &&
            $request->acceptsJson()
        ) {
            if ($exception->guards()[0] === 'student') {
                $response = [
                    'status' => 0,
                    'message' => 'User is Unauthenticated'
                ];
                return response()->json($response, 401);
            }

            $response = [
                'data' => [],
                'status' => 'error',
                'message' => 'User is Unauthenticated'
            ];
            return response()->json($response, 401);
        }

        return parent::render($request, $exception);
    }
}
