package repositories

import (
	"context"

	"gorm.io/gorm"

	"inventory-service/internal/models"
)

type StockMovementRepository struct {
	db *gorm.DB
}

func NewStockMovementRepository(db *gorm.DB) *StockMovementRepository {
	return &StockMovementRepository{db: db}
}

func (r *StockMovementRepository) Create(
	ctx context.Context,
	movement *models.StockMovement,
) error {
	return r.db.WithContext(ctx).Create(movement).Error
}

func (r *StockMovementRepository) FindByInventoryItemID(
	ctx context.Context,
	itemID uint64,
	limit int,
) ([]models.StockMovement, error) {
	var movements []models.StockMovement

	err := r.db.WithContext(ctx).
		Where("inventory_item_id = ?", itemID).
		Order("id DESC").
		Limit(limit).
		Find(&movements).Error

	return movements, err
}

func (r *StockMovementRepository) ExistsByIdempotencyKey(
	ctx context.Context,
	key string,
) (bool, error) {
	var count int64

	err := r.db.WithContext(ctx).
		Model(&models.StockMovement{}).
		Where("idempotency_key = ?", key).
		Count(&count).Error

	return count > 0, err
}
