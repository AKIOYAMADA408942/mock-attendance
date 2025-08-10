<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Auth\AuthenticationException;
class AuthBoth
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
        if(Auth::guard('admin')->check()){
            Auth::shouldUse('admin');
            return $next($request);
        }

        if(Auth::guard('web')->check()){
            if(Auth::guard('web')->user()->hasVerifiedEmail()){
                Auth::shouldUse('web');
                return $next($request);
            }
        }

        throw new AuthenticationException();
    }
}
