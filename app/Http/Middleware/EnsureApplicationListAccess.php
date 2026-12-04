<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Symfony\Component\HttpFoundation\Response;

class EnsureApplicationListAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        // 未ログインの場合はアクセス禁止
        if (!$request->user()) {
            abort(403);
        }

        // 管理者の場合はメール認証不要
        if ($request->user()->admin_status) {
            return $next($request);
        }

        // 一般ユーザーの場合はメール認証必須
        return app(EnsureEmailIsVerified::class)
            ->handle($request, $next);
    }
}