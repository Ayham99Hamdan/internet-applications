<?php

namespace App\DTOs;

use Spatie\LaravelData\Data;

class LoginData extends Data
{
    public function __construct(public string $mobile, public string $password)
    {

    }
}
