<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentActivity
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
       if (!$request->hasHeader('admin')) {
    // 'admin' header exists and its value is 'true', update 'last_login'
    if (Auth::check()) {
        DB::table('students')
            ->where('id', Auth::user()->id)
            ->update(['last_login' => now()]);
    }
}

        
        return $next($request);
    }
}
