package repositories

import (
	"context"

	"gorm.io/gorm"
	"gorm.io/gorm/clause"

	"inventory-service/internal/models"
)

type StockBalanceRepository struct {
	db *gorm.DB
}

func NewStockBalanceRepository(db *gorm.DB) *StockBalanceRepository {
	return &StockBalanceRepository{db: db}
}

func (r *StockBalanceRepository) Create(
	ctx context.Context,
	balance *models.StockBalance,
) error {
	return r.db.WithContext(ctx).Create(balance).Error
}

func (r *StockBalanceRepository) FindByInventoryItemID(
	ctx context.Context,
	itemID uint64,
) (*models.StockBalance, error) {
	var balance models.StockBalance

	err := r.db.WithContext(ctx).
		Where("inventory_item_id = ?", itemID).
		First(&balance).Error

	if err != nil {
		return nil, err
	}

	return &balance, nil
}

func (r *StockBalanceRepository) LockByInventoryItemID(
	ctx context.Context,
	itemID uint64,
) (*models.StockBalance, error) {
	var balance models.StockBalance

	err := r.db.WithContext(ctx).
		Clauses(clause.Locking{Strength: "UPDATE"}).
		Where("inventory_item_id = ?", itemID).
		First(&balance).Error

	if err != nil {
		return nil, err
	}

	return &balance, nil
}

func (r *StockBalanceRepository) Update(
	ctx context.Context,
	balance *models.StockBalance,
) error {
	return r.db.WithContext(ctx).
		Model(balance).
		Select("quantity_on_hand", "quantity_reserved").
		Updates(balance).Error
}

func (r *StockBalanceRepository) FindByInventoryItemIDs(
	ctx context.Context,
	itemIDs []uint64,
) ([]models.StockBalance, error) {

	if len(itemIDs) == 0 {
		return []models.StockBalance{}, nil
	}

	var balances []models.StockBalance

	err := r.db.WithContext(ctx).
		Where("inventory_item_id IN ?", itemIDs).
		Find(&balances).Error

	if err != nil {
		return nil, err
	}

	return balances, nil
}
