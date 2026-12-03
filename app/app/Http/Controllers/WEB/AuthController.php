<?php

namespace App\Http\Controllers\WEB;

use App\Http\Controllers\Controller;
use App\Http\Requests\WEB\LoginRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use \Str;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function login(LoginRequest $request)
    {

        DB::connection()->useWriteConnectionWhenReading();


        $mobile = phone($request->mobile, 'SY');
        $request->merge(['mobile' => $mobile]);
        // Retrieve user by mobile
        $user = User::where('mobile', $request->mobile)->first();

        $throttleKey = Str::transliterate(Str::lower($request->mobile).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            RateLimiter::availableIn($throttleKey);

            return redirect()->back()->withErrors(['error' => trans('response.throttle', ['seconds' => 60])]);
        }




        // Check if the user exists and the provided password matches the stored hash
        if (!$user || !Hash::check($request->password, $user->password) || !$user->hasRole('admin')) {
            RateLimiter::hit($throttleKey,60);
            return redirect()->back()->withErrors(['error' => trans('response.invalid_password')]);
        }

        // Attempt to authenticate the user
        else{
            $credentials = $request->only('mobile', 'password');
            Auth::guard('web')->attempt($credentials);
            RateLimiter::clear($throttleKey);
            return redirect('/');
        }


    }
}
