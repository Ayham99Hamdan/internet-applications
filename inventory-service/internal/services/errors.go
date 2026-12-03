package services

import "errors"

var (
	ErrInventoryItemNotFound = errors.New("inventory item not found")
	ErrStockBalanceNotFound  = errors.New("stock balance not found")
	ErrInsufficientStock     = errors.New("insufficient available stock")
	ErrReservationNotFound   = errors.New("reservation not found")
	ErrInventoryItemExists   = errors.New("reservation already exists")
	ErrInvalidReservation    = errors.New("invalid reservation status")
	ErrInvalidQuantity       = errors.New("quantity must be greater than zero")
	ErrInvalidInput          = errors.New("invalid input")
)
