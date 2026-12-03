package services

import (
	"context"

	"gorm.io/gorm"

	"inventory-service/internal/models"
	"inventory-service/internal/repositories"
)

type StockService struct {
	db *gorm.DB
}

func NewStockService(db *gorm.DB) *StockService {
	return &StockService{db: db}
}

// AddStock adds physical stock to inventory.
func (s *StockService) AddStock(
	ctx context.Context,
	itemID uint64,
	quantity uint64,
	notes *string,
) error {

	if itemID == 0 || quantity == 0 {
		return ErrInvalidQuantity
	}

	return s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {

		balanceRepo := repositories.NewStockBalanceRepository(tx)
		movementRepo := repositories.NewStockMovementRepository(tx)

		balance, err := balanceRepo.LockByInventoryItemID(ctx, itemID)
		if err != nil {
			return err
		}

		if ^uint64(0)-balance.QuantityOnHand < quantity {
			return ErrInvalidInput
		}

		balance.QuantityOnHand += quantity

		if err := balanceRepo.Update(ctx, balance); err != nil {
			return err
		}

		movement := models.StockMovement{
			InventoryItemID: itemID,
			MovementType:    models.MovementTypeStockIn,
			Quantity:        quantity,
			Notes:           notes,
		}

		return movementRepo.Create(ctx, &movement)
	})
}

// RemoveStock removes available stock from inventory.
func (s *StockService) RemoveStock(
	ctx context.Context,
	itemID uint64,
	quantity uint64,
	notes *string,
) error {

	if itemID == 0 || quantity == 0 {
		return ErrInvalidQuantity
	}

	return s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {

		balanceRepo := repositories.NewStockBalanceRepository(tx)
		movementRepo := repositories.NewStockMovementRepository(tx)

		balance, err := balanceRepo.LockByInventoryItemID(ctx, itemID)
		if err != nil {
			return err
		}

		if balance.QuantityReserved > balance.QuantityOnHand {
			return ErrInvalidInput
		}

		available := balance.QuantityOnHand - balance.QuantityReserved

		if available < quantity {
			return ErrInsufficientStock
		}

		balance.QuantityOnHand -= quantity

		if err := balanceRepo.Update(ctx, balance); err != nil {
			return err
		}

		movement := models.StockMovement{
			InventoryItemID: itemID,
			MovementType:    models.MovementTypeStockOut,
			Quantity:        quantity,
			Notes:           notes,
		}

		return movementRepo.Create(ctx, &movement)
	})
}

// GetAvailableStock returns the available quantity.
func (s *StockService) GetAvailableStock(
	ctx context.Context,
	itemID uint64,
) (uint64, error) {

	balanceRepo := repositories.NewStockBalanceRepository(s.db)

	balance, err := balanceRepo.FindByInventoryItemID(ctx, itemID)
	if err != nil {
		return 0, err
	}

	if balance.QuantityReserved > balance.QuantityOnHand {
		return 0, ErrInvalidInput
	}

	return balance.QuantityOnHand - balance.QuantityReserved, nil
}

// CreateInventoryItem creates an inventory item with an initial stock balance.
func (s *StockService) CreateInventoryItem(
	ctx context.Context,
	productID uint64,
) (*models.InventoryItem, error) {

	if productID == 0 {
		return nil, ErrInvalidInput
	}

	var item models.InventoryItem

	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {

		itemRepo := repositories.NewInventoryItemRepository(tx)
		balanceRepo := repositories.NewStockBalanceRepository(tx)

		item = models.InventoryItem{
			ProductID: productID,
		}

		if err := itemRepo.Create(ctx, &item); err != nil {
			return err
		}

		balance := models.StockBalance{
			InventoryItemID:  item.ID,
			QuantityOnHand:   0,
			QuantityReserved: 0,
		}

		if err := balanceRepo.Create(ctx, &balance); err != nil {
			return err
		}

		return nil
	})

	if err != nil {
		return nil, err
	}

	return &item, nil
}

func (s *StockService) GetStockBalance(
	ctx context.Context,
	itemID uint64,
) (*models.StockBalance, error) {

	balanceRepo := repositories.NewStockBalanceRepository(s.db)

	balance, err := balanceRepo.FindByInventoryItemID(ctx, itemID)
	if err != nil {
		return nil, err
	}

	if balance.QuantityReserved > balance.QuantityOnHand {
		return nil, ErrInvalidInput
	}

	return balance, nil
}

// GetAvailableStocks returns available quantities for multiple products.
func (s *StockService) GetAvailableStocks(
	ctx context.Context,
	productIDs []uint64,
) (map[uint64]uint64, error) {

	result := make(map[uint64]uint64, len(productIDs))

	if len(productIDs) == 0 {
		return result, nil
	}

	itemRepo := repositories.NewInventoryItemRepository(s.db)
	balanceRepo := repositories.NewStockBalanceRepository(s.db)

	// Get inventory items for all products.
	items, err := itemRepo.FindByProductIDs(ctx, productIDs)
	if err != nil {
		return nil, err
	}

	if len(items) == 0 {
		for _, productID := range productIDs {
			result[productID] = 0
		}

		return result, nil
	}

	// Map inventory item IDs to product IDs.
	itemIDs := make([]uint64, 0, len(items))
	productByItemID := make(map[uint64]uint64, len(items))

	for _, item := range items {
		itemIDs = append(itemIDs, item.ID)
		productByItemID[item.ID] = item.ProductID
	}

	// Get all stock balances in one query.
	balances, err := balanceRepo.FindByInventoryItemIDs(ctx, itemIDs)
	if err != nil {
		return nil, err
	}

	// Default all requested products to zero.
	for _, productID := range productIDs {
		result[productID] = 0
	}

	// Calculate available quantities.
	for _, balance := range balances {

		if balance.QuantityReserved > balance.QuantityOnHand {
			return nil, ErrInvalidInput
		}

		productID := productByItemID[balance.InventoryItemID]

		result[productID] = balance.QuantityOnHand - balance.QuantityReserved
	}

	return result, nil
}
