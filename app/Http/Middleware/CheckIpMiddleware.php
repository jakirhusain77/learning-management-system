<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckIpMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $allowedIps = explode(',', config('app.allowed_ips'));
        $currentIp = $request->server('HTTP_CF_CONNECTING_IP');

        Log::info('This is current ip ' . $currentIp);
        Log::info('This is allowed ip ' . config('app.allowed_ips'));

        // if (in_array($currentIp, $allowedIps)) {
        return $next($request);
        // }

        // abort(403, 'Unauthorized. Please make sure VPN is on and your IP address is allowed.');
    }
}
