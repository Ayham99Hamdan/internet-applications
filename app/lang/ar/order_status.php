<?php

use App\Enums\OrderStatus;

return [
    OrderStatus::SUCCESS => 'تم تسليم الطلب',
    OrderStatus::CONFIRMED => 'تم تأكيد الطلب',
    OrderStatus::ON_THE_WAY => 'الطلب في طريقه إليك',
    OrderStatus::PENDING    => 'الطلب في قائمة الإنتظار',
    OrderStatus::CANCELED   => 'الطلب ملغي',

    'driver_' . OrderStatus::CONFIRMED => 'مسند اليك',
    'driver_' . OrderStatus::ON_THE_WAY => 'جاري التوصيل',
    'driver_' . OrderStatus::SUCCESS    => 'تم التسليم',
    'driver_' . OrderStatus::CANCELED   => 'ملغي'
];
