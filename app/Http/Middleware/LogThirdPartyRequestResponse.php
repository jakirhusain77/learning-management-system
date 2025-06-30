<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\LawSikho\Entities\ThirdPartyLog;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class LogThirdPartyRequestResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Store request data temporarily
        $requestData = [
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'headers' => json_encode($request->headers->all()),
            'body' => json_encode($request->all())
        ];

        $response = $next($request);

        // Save to DB after response is available
        ThirdPartyLog::create([
            'service_name' => 'LawSikho',
            'request_url' => $requestData['url'],
            'request_method' => $requestData['method'],
            'request_headers' => $requestData['headers'],
            'request_body' => $requestData['body'],
            'response_status' => $response->getStatusCode(),
            'response_body' => $response->getContent(),
            'called_at' => now(),
        ]);

        return $response;
    }
}
