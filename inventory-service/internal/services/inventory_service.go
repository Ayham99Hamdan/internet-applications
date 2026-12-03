package services

import (
	"context"

	"gorm.io/gorm"

	"inventory-service/internal/models"
	"inventory-service/internal/repositories"
)

type InventoryService struct {
	db *gorm.DB
}

func NewInventoryService(db *gorm.DB) *InventoryService {
	return &InventoryService{db: db}
}

func (s *InventoryService) CreateInventoryItem(
	ctx context.Context,
	productID uint64,
	sku *string,
) (*models.InventoryItem, error) {

	if productID == 0 {
		return nil, ErrInvalidInput
	}

	var item models.InventoryItem

	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {

		itemRepo := repositories.NewInventoryItemRepository(tx)
		balanceRepo := repositories.NewStockBalanceRepository(tx)

		_, err := itemRepo.FindByProductID(ctx, productID)

		if err == nil {
			return ErrInventoryItemExists
		}

		if err != gorm.ErrRecordNotFound {
			return err
		}

		item = models.InventoryItem{
			ProductID: productID,
			SKU:       sku,
		}

		if err := itemRepo.Create(ctx, &item); err != nil {
			return err
		}

		balance := models.StockBalance{
			InventoryItemID:  item.ID,
			QuantityOnHand:   0,
			QuantityReserved: 0,
		}

		return balanceRepo.Create(ctx, &balance)
	})

	if err != nil {
		return nil, err
	}

	return &item, nil
}
