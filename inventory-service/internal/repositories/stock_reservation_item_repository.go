package repositories

import (
	"context"

	"gorm.io/gorm"

	"inventory-service/internal/models"
)

type StockReservationItemRepository struct {
	db *gorm.DB
}

func NewStockReservationItemRepository(db *gorm.DB) *StockReservationItemRepository {
	return &StockReservationItemRepository{db: db}
}

func (r *StockReservationItemRepository) CreateBatch(
	ctx context.Context,
	items []models.StockReservationItem,
) error {
	if len(items) == 0 {
		return nil
	}

	return r.db.WithContext(ctx).Create(&items).Error
}

func (r *StockReservationItemRepository) FindByReservationID(
	ctx context.Context,
	reservationID uint64,
) ([]models.StockReservationItem, error) {
	var items []models.StockReservationItem

	err := r.db.WithContext(ctx).
		Where("reservation_id = ?", reservationID).
		Find(&items).Error

	return items, err
}

func (r *StockReservationItemRepository) DeleteByReservationID(
	ctx context.Context,
	reservationID uint64,
) error {
	return r.db.WithContext(ctx).
		Where("reservation_id = ?", reservationID).
		Delete(&models.StockReservationItem{}).Error
}
