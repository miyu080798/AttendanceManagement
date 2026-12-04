<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Fortify;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Http\Responses\LoginResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use App\Http\Responses\LogoutResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\FortifyLoginRequest;
use Laravel\Fortify\Http\Requests\LoginRequest as OriginalLoginRequest;


class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            LoginResponseContract::class,
            LoginResponse::class
        );

        $this->app->singleton(
            LogoutResponseContract::class,
            LogoutResponse::class
        );

        $this->app->bind(
            OriginalLoginRequest::class,
            FortifyLoginRequest::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::authenticateThrough(function ($request) {
            if ($request->is('admin/login')) {
                $formRequest = app(\App\Http\Requests\AdminLoginRequest::class);
            }
            else {
                $formRequest = app(\App\Http\Requests\LoginRequest::class);
            }

            return [
                \Laravel\Fortify\Actions\EnsureLoginIsNotThrottled::class,
                \Laravel\Fortify\Actions\CanonicalizeUsername::class,
                \Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable::class,
                \Laravel\Fortify\Actions\AttemptToAuthenticate::class,
                \Laravel\Fortify\Actions\PrepareAuthenticatedSession::class,
            ];
        });

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        // ログインフォームのビューを指定
        Fortify::loginView(function () {
            return view('user.user-login');
        });

        // ユーザー登録フォームのビューを指定
        Fortify::registerView(function () {
            return view('user.register');
        });

        // 一般ユーザーのみログインを許可する
        Fortify::authenticateUsing(function (Request $request) {
            // 管理者ログイン画面からの送信かを判定
            $isAdminLogin = $request->is('admin/login');

            // ログイン画面に応じてユーザーを検索
            $user = User::where('email', $request->email)
                ->where('admin_status', $isAdminLogin)
                ->first();

            // パスワードを確認
            if ($user && Hash::check($request->password, $user->password)) {
                return $user;
            }

            return null;
        });

        // Fortifyのログアウトルートにミドルウェアを追加
        \Route::getRoutes()
            ->getByName('logout')
            ?->middleware('remember.logout');

        app()->booted(function () {
            $route = \Illuminate\Support\Facades\Route::getRoutes()
                ->getByName('logout');

            if ($route) {
                $route->middleware('remember.logout');
            }
        });

        Fortify::verifyEmailView(function () {
            return view('auth.verify-email');
        });
    }
}
