package repositories

import (
	"context"

	"gorm.io/gorm"

	"inventory-service/internal/models"
)

type InventoryItemRepository struct {
	db *gorm.DB
}

func NewInventoryItemRepository(db *gorm.DB) *InventoryItemRepository {
	return &InventoryItemRepository{db: db}
}

func (r *InventoryItemRepository) Create(
	ctx context.Context,
	item *models.InventoryItem,
) error {
	return r.db.WithContext(ctx).Create(item).Error
}

func (r *InventoryItemRepository) FindByID(
	ctx context.Context,
	id uint64,
) (*models.InventoryItem, error) {
	var item models.InventoryItem

	err := r.db.WithContext(ctx).
		First(&item, id).Error

	if err != nil {
		return nil, err
	}

	return &item, nil
}

func (r *InventoryItemRepository) FindByProductID(
	ctx context.Context,
	productID uint64,
) (*models.InventoryItem, error) {
	var item models.InventoryItem

	err := r.db.WithContext(ctx).
		Where("product_id = ?", productID).
		First(&item).Error

	if err != nil {
		return nil, err
	}

	return &item, nil
}

func (r *InventoryItemRepository) FindByProductIDs(
	ctx context.Context,
	productIDs []uint64,
) ([]models.InventoryItem, error) {

	if len(productIDs) == 0 {
		return []models.InventoryItem{}, nil
	}

	var items []models.InventoryItem

	err := r.db.WithContext(ctx).
		Where("product_id IN ?", productIDs).
		Find(&items).Error

	if err != nil {
		return nil, err
	}

	return items, nil
}
