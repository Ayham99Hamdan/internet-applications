<?php
// GENERATED CODE -- DO NOT EDIT!

namespace App\Grpc\Inventory\V1;

/**
 */
class InventoryServiceClient extends \Grpc\BaseStub {

    /**
     * @param string $hostname hostname
     * @param array $opts channel options
     * @param \Grpc\Channel $channel (optional) re-use channel object
     */
    public function __construct($hostname, $opts, $channel = null) {
        parent::__construct($hostname, $opts, $channel);
    }

    /**
     * @param \App\Grpc\Inventory\V1\CreateInventoryItemRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\CreateInventoryItemResponse>
     */
    public function CreateInventoryItem(\App\Grpc\Inventory\V1\CreateInventoryItemRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/CreateInventoryItem',
        $argument,
        ['\App\Grpc\Inventory\V1\CreateInventoryItemResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Inventory\V1\AddStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\StockOperationResponse>
     */
    public function AddStock(\App\Grpc\Inventory\V1\AddStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/AddStock',
        $argument,
        ['\App\Grpc\Inventory\V1\StockOperationResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Inventory\V1\RemoveStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\StockOperationResponse>
     */
    public function RemoveStock(\App\Grpc\Inventory\V1\RemoveStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/RemoveStock',
        $argument,
        ['\App\Grpc\Inventory\V1\StockOperationResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Inventory\V1\GetAvailableStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\GetAvailableStockResponse>
     */
    public function GetAvailableStock(\App\Grpc\Inventory\V1\GetAvailableStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/GetAvailableStock',
        $argument,
        ['\App\Grpc\Inventory\V1\GetAvailableStockResponse', 'decode'],
        $metadata, $options);
    }


    /**
     * @param \App\Grpc\Inventory\V1\GetAvailableStocksRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\GetAvailableStocksResponse>
     */
    public function GetAvailableStocks(\App\Grpc\Inventory\V1\GetAvailableStocksRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/GetAvailableStocks',
        $argument,
        ['\App\Grpc\Inventory\V1\GetAvailableStocksResponse', 'decode'],
        $metadata, $options);
    }


    /**
     * @param \App\Grpc\Inventory\V1\ReserveStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\ReserveStockResponse>
     */
    public function ReserveStock(\App\Grpc\Inventory\V1\ReserveStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ReserveStock',
        $argument,
        ['\App\Grpc\Inventory\V1\ReserveStockResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Inventory\V1\ReservationRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\ReservationResponse>
     */
    public function ConfirmReservation(\App\Grpc\Inventory\V1\ReservationRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ConfirmReservation',
        $argument,
        ['\App\Grpc\Inventory\V1\ReservationResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \App\Grpc\Inventory\V1\ReservationRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\App\Grpc\Inventory\V1\ReservationResponse>
     */
    public function ReleaseReservation(\App\Grpc\Inventory\V1\ReservationRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ReleaseReservation',
        $argument,
        ['\App\Grpc\Inventory\V1\ReservationResponse', 'decode'],
        $metadata, $options);
    }

}
