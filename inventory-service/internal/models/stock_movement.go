package models

import "time"

type StockMovement struct {
	ID              uint64       `gorm:"primaryKey;autoIncrement"`
	InventoryItemID uint64       `gorm:"not null;index:idx_movement_inventory"`
	MovementType    MovementType `gorm:"type:enum('STOCK_IN','STOCK_OUT','RESERVED','RELEASED','ADJUSTMENT_IN','ADJUSTMENT_OUT');not null"`
	Quantity        uint64       `gorm:"not null"`
	ReferenceType   *string      `gorm:"size:50;index:idx_movement_reference"`
	ReferenceID     *uint64      `gorm:"index:idx_movement_reference"`
	IdempotencyKey  *string      `gorm:"size:100;uniqueIndex:uq_movement_idempotency"`
	Notes           *string      `gorm:"type:text"`
	CreatedAt       *time.Time

	InventoryItem InventoryItem `gorm:"foreignKey:InventoryItemID"`
}
