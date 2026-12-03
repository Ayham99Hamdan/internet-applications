package models

import "time"

type StockReservation struct {
	ID          uint64            `gorm:"primaryKey;autoIncrement"`
	OrderID     uint64            `gorm:"not null;uniqueIndex:uq_reservation_order"`
	Status      ReservationStatus `gorm:"type:enum('RESERVED','CONFIRMED','RELEASED','EXPIRED');not null;default:RESERVED;index:idx_reservation_status"`
	ExpiresAt   *time.Time        `gorm:"index:idx_reservation_expires"`
	ConfirmedAt *time.Time
	ReleasedAt  *time.Time
	CreatedAt   *time.Time
	UpdatedAt   *time.Time

	Items []StockReservationItem `gorm:"foreignKey:ReservationID"`
}
