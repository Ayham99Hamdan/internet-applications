package repositories

import (
	"context"

	"gorm.io/gorm"
	"gorm.io/gorm/clause"

	"inventory-service/internal/models"
)

type StockReservationRepository struct {
	db *gorm.DB
}

func NewStockReservationRepository(db *gorm.DB) *StockReservationRepository {
	return &StockReservationRepository{db: db}
}

func (r *StockReservationRepository) Create(
	ctx context.Context,
	reservation *models.StockReservation,
) error {
	return r.db.WithContext(ctx).Create(reservation).Error
}

func (r *StockReservationRepository) FindByID(
	ctx context.Context,
	id uint64,
) (*models.StockReservation, error) {
	var reservation models.StockReservation

	err := r.db.WithContext(ctx).
		Preload("Items").
		First(&reservation, id).Error

	if err != nil {
		return nil, err
	}

	return &reservation, nil
}

func (r *StockReservationRepository) FindByOrderID(
	ctx context.Context,
	orderID uint64,
) (*models.StockReservation, error) {
	var reservation models.StockReservation

	err := r.db.WithContext(ctx).
		Preload("Items").
		Where("order_id = ?", orderID).
		First(&reservation).Error

	if err != nil {
		return nil, err
	}

	return &reservation, nil
}

func (r *StockReservationRepository) Update(
	ctx context.Context,
	reservation *models.StockReservation,
) error {
	return r.db.WithContext(ctx).
		Model(reservation).
		Select("status", "expires_at", "confirmed_at", "released_at").
		Updates(reservation).Error
}

func (r *StockReservationRepository) LockByOrderID(
	ctx context.Context,
	orderID uint64,
) (*models.StockReservation, error) {

	var reservation models.StockReservation

	err := r.db.WithContext(ctx).
		Clauses(clause.Locking{Strength: "UPDATE"}).
		Preload("Items").
		Where("order_id = ?", orderID).
		First(&reservation).Error

	if err != nil {
		return nil, err
	}

	return &reservation, nil
}
