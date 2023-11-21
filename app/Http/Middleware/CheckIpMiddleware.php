<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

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
        $allowedIp = '192.46.212.76';
        $currentIp = $request->ip();

        if ($currentIp == $allowedIp) {
            return $next($request);
        }

        abort(403, 'Unauthorized. Please make sure VPN is on and your IP address is allowed.');
    }
}


