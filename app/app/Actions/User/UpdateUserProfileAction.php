<?php

namespace App\Actions\User;

use App\DTOs\UserData;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;

class UpdateUserProfileAction {

    public function execute(UserData $data) : JsonResource
    {
         /** @var User */

        $user = Auth::user();
        $user->f_name = $data->f_name;
        $user->l_name = $data->l_name;
        if($data->password != null)
            $user->password = bcrypt($data->password);
        $user->save();

        return UserResource::make($user);
    }
}
