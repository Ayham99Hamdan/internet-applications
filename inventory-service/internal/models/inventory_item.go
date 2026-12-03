package models

import "time"

type InventoryItem struct {
	ID        uint64  `gorm:"primaryKey;autoIncrement"`
	ProductID uint64  `gorm:"not null;uniqueIndex:uq_inventory_product"`
	SKU       *string `gorm:"size:100;uniqueIndex:uq_inventory_sku"`
	CreatedAt *time.Time
	UpdatedAt *time.Time

	StockBalance *StockBalance `gorm:"foreignKey:InventoryItemID"`
}
