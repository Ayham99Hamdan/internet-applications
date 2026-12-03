<?php

namespace App\Actions\Auth;

use App\DTOs\LoginData;
use App\Exceptions\InvalidLoginException;
use App\Http\Middleware\ReadYourWrites;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use \Str;

class LoginAction {

    public function execute(LoginData $data) : array
    {
        /** @var User */
        $user = User::where('mobile', $data->mobile)->first();




        $throttleKey = Str::transliterate(Str::lower($data->mobile).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            RateLimiter::availableIn($throttleKey);

            throw new ThrottleRequestsException();
        }

        if (!$user || !Auth::attempt(['mobile' => $data->mobile, 'password' => $data->password])) {
                RateLimiter::hit($throttleKey,60);
                throw new InvalidLoginException();
            }

        /** @var \Laravel\Sanctum\Token|null */
        $token = $user->tokens();
        if ($token) {
            $token->delete();
        }
        /** @var string */
        $token = $user->createToken('MyApp')->plainTextToken;


        ReadYourWrites::pinBearer($token);

        RateLimiter::clear($throttleKey);
        return [
        'user' => new UserResource($user),
        'token' => $token
        ];

    }
}
