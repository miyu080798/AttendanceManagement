<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStaff
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 未ログイン、または一般ユーザ以外の場合はアクセス禁止
        if (!$request->user() || $request->user()->admin_status) {
            abort(403);
        }

        // 一般ユーザの場合は処理を続行
        return $next($request);
    }
}
