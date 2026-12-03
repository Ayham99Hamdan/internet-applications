<?php

namespace App\Enums;

final class CancelActor
{
    const ADMIN = 'admin';
    const USER = 'user';
    const DRIVER = 'driver';



    public static function toArray()
    {
        return [
            self::ADMIN,
            self::USER,
            self::DRIVER
        ];
    }
}
