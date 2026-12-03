<?php

namespace App\DTOs;


use Spatie\LaravelData\Attributes\MapName;
use App\Enums\OrderStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class OrderData extends Data {

    public function __construct(
        public ?int $userId,
        public ?int $driverId,
        public float $lat,
        public float $lang,
        public ?string $cancelBy,
        public ?string $cancelReason,
        public float $deliveryCost = 0,
        public float $partCost = 0,
        public float $fullCost = 0,
        public string $status = OrderStatus::PENDING,
    )
    {

    }
}
