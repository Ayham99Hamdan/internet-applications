<?php

namespace App\DTOs;


use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class OrderItemData extends Data {

    public function __construct(
        public int $productId,
        public ?int $orderId,
        public int $quantity,
        public ?float $price,
    )
    {

    }
}
