<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use Illuminate\Contracts\Auth\StatefulGuard;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Illuminate\Auth\Events\Registered;

class RegisterController extends Controller
{
    public function store(
        RegisterRequest $request,
        CreatesNewUsers $creator,
        StatefulGuard $guard
    )
    {
        $user = $creator->create($request->validated());

        event(new Registered($user));

        $guard->login($user);

        return redirect('/attendance');
    }
}
