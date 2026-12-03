<?php

namespace App\DTOs;

use Spatie\LaravelData\Data;

class UserData extends Data {

    public function __construct(
        public string $f_name,
        public string $l_name,
        public string $mobile = '',
        public string $password = ''
    )
    {

    }
}
