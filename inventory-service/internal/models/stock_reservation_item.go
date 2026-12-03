package models

import "time"

type StockReservationItem struct {
	ID              uint64 `gorm:"primaryKey;autoIncrement"`
	ReservationID   uint64 `gorm:"not null;uniqueIndex:uq_reservation_item"`
	InventoryItemID uint64 `gorm:"not null;uniqueIndex:uq_reservation_item"`
	Quantity        uint64 `gorm:"not null"`
	CreatedAt       *time.Time
	UpdatedAt       *time.Time

	Reservation   StockReservation `gorm:"foreignKey:ReservationID"`
	InventoryItem InventoryItem    `gorm:"foreignKey:InventoryItemID"`
}
