package models

type ReservationStatus string

const (
	ReservationStatusReserved  ReservationStatus = "RESERVED"
	ReservationStatusConfirmed ReservationStatus = "CONFIRMED"
	ReservationStatusReleased  ReservationStatus = "RELEASED"
	ReservationStatusExpired   ReservationStatus = "EXPIRED"
)

type MovementType string

const (
	MovementTypeStockIn       MovementType = "STOCK_IN"
	MovementTypeStockOut      MovementType = "STOCK_OUT"
	MovementTypeReserved      MovementType = "RESERVED"
	MovementTypeReleased      MovementType = "RELEASED"
	MovementTypeAdjustmentIn  MovementType = "ADJUSTMENT_IN"
	MovementTypeAdjustmentOut MovementType = "ADJUSTMENT_OUT"
)
