<?php

namespace App\Actions\Auth;

use App\DTOs\LoginData;
use App\DTOs\UserData;
use App\Models\User;

class RegisterUserAction {

    /** @param UserData $userData */
    public function execute(UserData $userData){

        /** @var User */
        $user = User::create($userData->toArray());

        $user->assignRole('client');

        /** @var LoginData */
        $loginData = new LoginData($userData->mobile, $userData->password, 'client');

        return app(LoginAction::class)->execute($loginData);

    }
}
