package grpc

import (
	"context"
	"errors"
	"log"
	"time"

	"google.golang.org/grpc/codes"
	"google.golang.org/grpc/metadata"
	"google.golang.org/grpc/status"
	"gorm.io/gorm"

	inventoryv1 "inventory-service/cmd/server/proto/inventory/v1"
	"inventory-service/internal/repositories"
	"inventory-service/internal/services"
)

type InventoryHandler struct {
	inventoryv1.UnimplementedInventoryServiceServer

	stockService       *services.StockService
	reservationService *services.ReservationService
	itemRepository     *repositories.InventoryItemRepository
}

func NewInventoryHandler(
	stockService *services.StockService,
	reservationService *services.ReservationService,
	itemRepository *repositories.InventoryItemRepository,
) *InventoryHandler {
	return &InventoryHandler{
		stockService:       stockService,
		reservationService: reservationService,
		itemRepository:     itemRepository,
	}
}

// getCorrelationID extracts the correlation ID from incoming gRPC metadata.
func getCorrelationID(ctx context.Context) string {
	md, ok := metadata.FromIncomingContext(ctx)
	if !ok {
		return ""
	}

	values := md.Get("x-correlation-id")
	if len(values) == 0 {
		return ""
	}

	return values[0]
}

// logInventoryRequest logs every incoming inventory operation.
func logInventoryRequest(ctx context.Context, method string) {
	correlationID := getCorrelationID(ctx)

	if correlationID == "" {
		log.Printf(
			"INVENTORY_REQUEST correlation_id=missing method=%s",
			method,
		)
		return
	}

	log.Printf(
		"INVENTORY_REQUEST correlation_id=%s method=%s",
		correlationID,
		method,
	)
}

// CreateInventoryItem creates an inventory item.
func (h *InventoryHandler) CreateInventoryItem(
	ctx context.Context,
	req *inventoryv1.CreateInventoryItemRequest,
) (*inventoryv1.CreateInventoryItemResponse, error) {

	logInventoryRequest(ctx, "CreateInventoryItem")

	if req.GetProductId() == 0 {
		return nil, status.Error(codes.InvalidArgument, "product_id is required")
	}

	item, err := h.stockService.CreateInventoryItem(
		ctx,
		req.GetProductId(),
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return &inventoryv1.CreateInventoryItemResponse{
		InventoryItemId: item.ID,
		ProductId:       item.ProductID,
	}, nil
}

// AddStock adds physical stock.
func (h *InventoryHandler) AddStock(
	ctx context.Context,
	req *inventoryv1.AddStockRequest,
) (*inventoryv1.StockOperationResponse, error) {

	logInventoryRequest(ctx, "AddStock")

	if req.GetProductId() == 0 || req.GetQuantity() == 0 {
		return nil, status.Error(codes.InvalidArgument, "invalid product_id or quantity")
	}

	item, err := h.itemRepository.FindByProductID(
		ctx,
		req.GetProductId(),
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	var notes *string
	if req.GetNotes() != "" {
		notes = stringPtr(req.GetNotes())
	}

	err = h.stockService.AddStock(
		ctx,
		item.ID,
		req.GetQuantity(),
		notes,
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return h.stockOperationResponse(ctx, item.ID, req.GetProductId())
}

// RemoveStock removes available stock.
func (h *InventoryHandler) RemoveStock(
	ctx context.Context,
	req *inventoryv1.RemoveStockRequest,
) (*inventoryv1.StockOperationResponse, error) {

	logInventoryRequest(ctx, "RemoveStock")

	if req.GetProductId() == 0 || req.GetQuantity() == 0 {
		return nil, status.Error(codes.InvalidArgument, "invalid product_id or quantity")
	}

	item, err := h.itemRepository.FindByProductID(
		ctx,
		req.GetProductId(),
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	var notes *string
	if req.GetNotes() != "" {
		notes = stringPtr(req.GetNotes())
	}

	err = h.stockService.RemoveStock(
		ctx,
		item.ID,
		req.GetQuantity(),
		notes,
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return h.stockOperationResponse(ctx, item.ID, req.GetProductId())
}

// GetAvailableStock returns available stock.
func (h *InventoryHandler) GetAvailableStock(
	ctx context.Context,
	req *inventoryv1.GetAvailableStockRequest,
) (*inventoryv1.GetAvailableStockResponse, error) {

	logInventoryRequest(ctx, "GetAvailableStock")

	if req.GetProductId() == 0 {
		return nil, status.Error(codes.InvalidArgument, "product_id is required")
	}

	item, err := h.itemRepository.FindByProductID(
		ctx,
		req.GetProductId(),
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	available, err := h.stockService.GetAvailableStock(
		ctx,
		item.ID,
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return &inventoryv1.GetAvailableStockResponse{
		ProductId:         req.GetProductId(),
		AvailableQuantity: available,
	}, nil
}

// GetAvailableStocks returns available stock for multiple products.
func (h *InventoryHandler) GetAvailableStocks(
	ctx context.Context,
	req *inventoryv1.GetAvailableStocksRequest,
) (*inventoryv1.GetAvailableStocksResponse, error) {

	logInventoryRequest(ctx, "GetAvailableStocks")

	productIDs := req.GetProductIds()

	if len(productIDs) == 0 {
		return nil, status.Error(
			codes.InvalidArgument,
			"product_ids are required",
		)
	}

	for _, productID := range productIDs {
		if productID == 0 {
			return nil, status.Error(
				codes.InvalidArgument,
				"product_id must be greater than zero",
			)
		}
	}

	quantities, err := h.stockService.GetAvailableStocks(
		ctx,
		productIDs,
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	response := &inventoryv1.GetAvailableStocksResponse{
		Items: make([]*inventoryv1.StockItem, 0, len(productIDs)),
	}

	for _, productID := range productIDs {
		response.Items = append(response.Items, &inventoryv1.StockItem{
			ProductId:         productID,
			AvailableQuantity: quantities[productID],
		})
	}

	return response, nil
}

// ReserveStock reserves stock for an order.
func (h *InventoryHandler) ReserveStock(
	ctx context.Context,
	req *inventoryv1.ReserveStockRequest,
) (*inventoryv1.ReserveStockResponse, error) {

	logInventoryRequest(ctx, "ReserveStock")

	if req.GetOrderId() == 0 || len(req.GetItems()) == 0 {
		return nil, status.Error(codes.InvalidArgument, "order_id and items are required")
	}

	items := make([]services.ReservationItemInput, 0, len(req.GetItems()))

	for _, requestedItem := range req.GetItems() {
		if requestedItem.GetProductId() == 0 ||
			requestedItem.GetQuantity() == 0 {
			return nil, status.Error(codes.InvalidArgument, "invalid reservation item")
		}

		item, err := h.itemRepository.FindByProductID(
			ctx,
			requestedItem.GetProductId(),
		)
		if err != nil {
			return nil, mapServiceError(err)
		}

		items = append(items, services.ReservationItemInput{
			InventoryItemID: item.ID,
			Quantity:        requestedItem.GetQuantity(),
		})
	}

	reservation, err := h.reservationService.ReserveStock(
		ctx,
		req.GetOrderId(),
		items,
		nil,
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	response := &inventoryv1.ReserveStockResponse{
		ReservationId: reservation.ID,
		Status:        string(reservation.Status),
	}

	if reservation.ExpiresAt != nil {
		response.ExpiresAt = reservation.ExpiresAt.Format(time.RFC3339)
	}

	return response, nil
}

// ConfirmReservation confirms an existing reservation.
func (h *InventoryHandler) ConfirmReservation(
	ctx context.Context,
	req *inventoryv1.ReservationRequest,
) (*inventoryv1.ReservationResponse, error) {

	logInventoryRequest(ctx, "ConfirmReservation")

	if req.GetOrderId() == 0 {
		return nil, status.Error(codes.InvalidArgument, "order_id is required")
	}

	err := h.reservationService.ConfirmReservation(
		ctx,
		req.GetOrderId(),
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return h.reservationResponse(ctx, req.GetOrderId())
}

// ReleaseReservation releases an existing reservation.
func (h *InventoryHandler) ReleaseReservation(
	ctx context.Context,
	req *inventoryv1.ReservationRequest,
) (*inventoryv1.ReservationResponse, error) {

	logInventoryRequest(ctx, "ReleaseReservation")

	if req.GetOrderId() == 0 {
		return nil, status.Error(codes.InvalidArgument, "order_id is required")
	}

	err := h.reservationService.ReleaseReservation(
		ctx,
		req.GetOrderId(),
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return h.reservationResponse(ctx, req.GetOrderId())
}

// stockOperationResponse builds a stock operation response.
func (h *InventoryHandler) stockOperationResponse(
	ctx context.Context,
	itemID uint64,
	productID uint64,
) (*inventoryv1.StockOperationResponse, error) {

	balance, err := h.stockService.GetStockBalance(ctx, itemID)
	if err != nil {
		return nil, mapServiceError(err)
	}

	available := balance.QuantityOnHand - balance.QuantityReserved

	return &inventoryv1.StockOperationResponse{
		ProductId:         productID,
		QuantityOnHand:    balance.QuantityOnHand,
		QuantityReserved:  balance.QuantityReserved,
		AvailableQuantity: available,
	}, nil
}

// reservationResponse loads the latest reservation state.
func (h *InventoryHandler) reservationResponse(
	ctx context.Context,
	orderID uint64,
) (*inventoryv1.ReservationResponse, error) {

	reservation, err := h.reservationService.GetReservationByOrderID(
		ctx,
		orderID,
	)
	if err != nil {
		return nil, mapServiceError(err)
	}

	return &inventoryv1.ReservationResponse{
		ReservationId: reservation.ID,
		Status:        string(reservation.Status),
	}, nil
}

// mapServiceError converts internal errors to gRPC status errors.
func mapServiceError(err error) error {
	switch {
	case err == nil:
		return nil

	case errors.Is(err, services.ErrInvalidInput),
		errors.Is(err, services.ErrInvalidQuantity):
		return status.Error(codes.InvalidArgument, err.Error())

	case errors.Is(err, services.ErrInventoryItemNotFound),
		errors.Is(err, services.ErrStockBalanceNotFound),
		errors.Is(err, services.ErrReservationNotFound),
		errors.Is(err, gorm.ErrRecordNotFound):
		return status.Error(codes.NotFound, err.Error())

	case errors.Is(err, services.ErrInsufficientStock),
		errors.Is(err, services.ErrInvalidReservation):
		return status.Error(codes.FailedPrecondition, err.Error())

	case errors.Is(err, services.ErrInventoryItemExists),
		errors.Is(err, gorm.ErrDuplicatedKey):
		return status.Error(codes.AlreadyExists, err.Error())

	case errors.Is(err, context.Canceled):
		return status.Error(codes.Canceled, err.Error())

	case errors.Is(err, context.DeadlineExceeded):
		return status.Error(codes.DeadlineExceeded, err.Error())

	default:
		return status.Error(codes.Internal, "internal server error")
	}
}

func stringPtr(value string) *string {
	return &value
}
