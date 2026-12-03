<?php

namespace App\Services\Inventory;

use App\Grpc\Inventory\V1\InventoryServiceClient;
use App\Grpc\Inventory\V1\ReserveStockRequest;
use App\Grpc\Inventory\V1\ReserveStockResponse;
use App\Grpc\Inventory\V1\ReservationItem;
use App\Grpc\Inventory\V1\ReservationRequest;
use App\Grpc\Inventory\V1\ReservationResponse;
use App\Grpc\Inventory\V1\CreateInventoryItemRequest;
use App\Grpc\Inventory\V1\CreateInventoryItemResponse;
use App\Grpc\Inventory\V1\AddStockRequest;
use App\Grpc\Inventory\V1\StockOperationResponse;
use App\Grpc\Inventory\V1\GetAvailableStockRequest;
use App\Grpc\Inventory\V1\GetAvailableStockResponse;
use App\Grpc\Inventory\V1\GetAvailableStocksRequest;
use App\Grpc\Inventory\V1\GetAvailableStocksResponse;
use Grpc\UnaryCall;

class InventoryGrpcClient
{
    private InventoryServiceClient $client;

    public function __construct()
    {
        $this->client = new InventoryServiceClient(
            config('services.inventory.grpc_host'),
            [
                'credentials' => \Grpc\ChannelCredentials::createInsecure(),
            ]
        );
    }

    /**
     * Build outgoing gRPC metadata with the current correlation ID.
     */
    private function getMetadata(): array
    {
        $correlationId = null;


        if (app()->bound('request')) {
            $correlationId = request()->attributes->get('correlation_id');
        }

        // Fallback for jobs and other non-HTTP execution contexts.
        if (!$correlationId) {
            $correlationId = \Illuminate\Support\Facades\Context::get('correlation_id');
        }

        if (!$correlationId) {
            return [];
        }

        return [
            'x-correlation-id' => [$correlationId],
        ];
    }

    public function reserveStock(
        int|string $orderId,
        array $items
    ): ReserveStockResponse {
        $request = new ReserveStockRequest();

        $request->setOrderId($orderId);

        $reservationItems = [];

        foreach ($items as $item) {
            $reservationItem = new ReservationItem();

            $reservationItem->setProductId($item['product_id']);
            $reservationItem->setQuantity($item['quantity']);

            $reservationItems[] = $reservationItem;
        }

        $request->setItems($reservationItems);

        return $this->execute(
            $this->client->ReserveStock($request, $this->getMetadata())
        );
    }

    public function confirmReservation(
        int|string $orderId
    ): ReservationResponse {
        $request = new ReservationRequest();

        $request->setOrderId($orderId);

        return $this->execute(
            $this->client->ConfirmReservation($request, $this->getMetadata())
        );
    }

    public function releaseReservation(
        int|string $orderId
    ): ReservationResponse {
        $request = new ReservationRequest();

        $request->setOrderId($orderId);

        return $this->execute(
            $this->client->ReleaseReservation($request, $this->getMetadata())
        );
    }

    public function createInventoryItem(
        int|string $productId
    ): CreateInventoryItemResponse {
        $request = new CreateInventoryItemRequest();

        $request->setProductId($productId);

        return $this->execute(
            $this->client->CreateInventoryItem($request, $this->getMetadata())
        );
    }

    public function addStock(
        int|string $productId,
        int|string $quantity,
        string $idempotencyKey,
        string $notes = ''
    ): StockOperationResponse {
        $request = new AddStockRequest();

        $request->setProductId($productId);
        $request->setQuantity($quantity);
        $request->setIdempotencyKey($idempotencyKey);
        $request->setNotes($notes);

        return $this->execute(
            $this->client->AddStock($request, $this->getMetadata())
        );
    }

    public function getAvailableStock(
        int|string $productId
    ): GetAvailableStockResponse {
        $request = new GetAvailableStockRequest();

        $request->setProductId($productId);

        return $this->execute(
            $this->client->GetAvailableStock($request, $this->getMetadata())
        );
    }

    public function getAvailableStocks(
        array $productIds
    ): GetAvailableStocksResponse {
        $request = new GetAvailableStocksRequest();

        $request->setProductIds($productIds);

        return $this->execute(
            $this->client->GetAvailableStocks($request, $this->getMetadata())
        );
    }

    private function execute(UnaryCall $call): object
    {
        [$response, $status] = $call->wait();

        if ($status->code !== \Grpc\STATUS_OK) {
            throw new \App\Exceptions\InventoryServiceException(
                $status->code,
                $status->details
            );
        }

        return $response;
    }
}
