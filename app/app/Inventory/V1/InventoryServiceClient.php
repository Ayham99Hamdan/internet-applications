<?php
// GENERATED CODE -- DO NOT EDIT!

namespace Inventory\V1;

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
     * @param \Inventory\V1\CreateInventoryItemRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\CreateInventoryItemResponse>
     */
    public function CreateInventoryItem(\Inventory\V1\CreateInventoryItemRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/CreateInventoryItem',
        $argument,
        ['\Inventory\V1\CreateInventoryItemResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\AddStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\StockOperationResponse>
     */
    public function AddStock(\Inventory\V1\AddStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/AddStock',
        $argument,
        ['\Inventory\V1\StockOperationResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\RemoveStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\StockOperationResponse>
     */
    public function RemoveStock(\Inventory\V1\RemoveStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/RemoveStock',
        $argument,
        ['\Inventory\V1\StockOperationResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\GetAvailableStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\GetAvailableStockResponse>
     */
    public function GetAvailableStock(\Inventory\V1\GetAvailableStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/GetAvailableStock',
        $argument,
        ['\Inventory\V1\GetAvailableStockResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\GetAvailableStocksRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\GetAvailableStocksResponse>
     */
    public function GetAvailableStocks(\Inventory\V1\GetAvailableStocksRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/GetAvailableStocks',
        $argument,
        ['\Inventory\V1\GetAvailableStocksResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\ReserveStockRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\ReserveStockResponse>
     */
    public function ReserveStock(\Inventory\V1\ReserveStockRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ReserveStock',
        $argument,
        ['\Inventory\V1\ReserveStockResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\ReservationRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\ReservationResponse>
     */
    public function ConfirmReservation(\Inventory\V1\ReservationRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ConfirmReservation',
        $argument,
        ['\Inventory\V1\ReservationResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Inventory\V1\ReservationRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall<\Inventory\V1\ReservationResponse>
     */
    public function ReleaseReservation(\Inventory\V1\ReservationRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/inventory.v1.InventoryService/ReleaseReservation',
        $argument,
        ['\Inventory\V1\ReservationResponse', 'decode'],
        $metadata, $options);
    }

}
