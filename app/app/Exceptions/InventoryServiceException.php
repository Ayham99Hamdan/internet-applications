<?php

namespace App\Exceptions;

use RuntimeException;

class InventoryServiceException extends RuntimeException
{
    public function __construct(
        public readonly int $grpcCode,
        public readonly string $grpcDetails,
    ) {
        parent::__construct(
            "Inventory gRPC Error [{$grpcCode}]: {$grpcDetails}"
        );
    }
}
