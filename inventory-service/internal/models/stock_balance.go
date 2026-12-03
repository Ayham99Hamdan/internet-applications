package models

import "time"

type StockBalance struct {
	ID               uint64 `gorm:"primaryKey;autoIncrement"`
	InventoryItemID  uint64 `gorm:"not null;uniqueIndex:uq_stock_inventory_item"`
	QuantityOnHand   uint64 `gorm:"not null;default:0"`
	QuantityReserved uint64 `gorm:"not null;default:0"`
	CreatedAt        *time.Time
	UpdatedAt        *time.Time

	InventoryItem InventoryItem `gorm:"foreignKey:InventoryItemID"`
}
