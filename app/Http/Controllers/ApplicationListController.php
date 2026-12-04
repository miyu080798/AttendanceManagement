<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ApplicationListController extends Controller
{
    public function index(Request $request)
    {
        // 管理者の場合
        if ($request->user()->admin_status) {
            return app(AdminApplicationController::class)->index();
        }

        // 一般ユーザーの場合
        return app(AttendanceController::class)->applicationList();
    }
}