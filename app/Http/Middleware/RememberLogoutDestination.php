<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RememberLogoutDestination
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // ログアウト前にユーザーの種類を判定する
        $isAdmin = $request->user()?->admin_status ?? false;

        // ログアウト後の遷移先をリクエスト属性に保存する
        $request->attributes->set(
            'logout_redirect',
            $isAdmin ? '/admin/login' : '/login'
        );

        return $next($request);
    }
}
