<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    protected function shouldReturnJson($request, Throwable $e)
    {
        return $request->is('api/*')
            || parent::shouldReturnJson($request, $e);
    }

    protected function convertExceptionToArray(Throwable $e)
    {
        if (request()->is('api/*')) {
            $statusCode = $this->isHttpException($e)
                ? $e->getStatusCode()
                : 500;

            if ($statusCode >= 500) {
                return [
                    'message' => 'サーバーエラーが発生しました。',
                ];
            }
        }

        return parent::convertExceptionToArray($e);
    }

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (
            NotFoundHttpException $e,
            $request
        ) {
            if ($request->is('api/v1/attendance-records/*')) {
                return response()->json([
                    'error' => '勤怠情報が見つかりませんでした。',
                ], 404);
            }
        });

        $this->renderable(function (
            AccessDeniedHttpException $e,
            $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => 'この操作を実行する権限がありません。',
                ], 403);
            }
        });
    }
}