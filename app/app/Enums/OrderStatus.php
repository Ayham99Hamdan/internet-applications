<?php

namespace App\Enums;

final class OrderStatus
{
    const SUCCESS = 'success';
    const CANCELED = 'canceled';
    const PENDING = 'pending';
    const CONFIRMED = 'confirmed';
    const ON_THE_WAY = 'on_the_way';


    public static function toArray()
    {
        return [
            self::SUCCESS,
            self::CANCELED,
            self::PENDING,
            self::CONFIRMED,
            self::ON_THE_WAY
        ];
    }
}
