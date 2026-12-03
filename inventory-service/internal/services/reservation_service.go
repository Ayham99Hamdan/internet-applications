package services

import (
	"context"
	"sort"
	"time"

	"gorm.io/gorm"

	"inventory-service/internal/models"
	"inventory-service/internal/repositories"
)

type ReservationItemInput struct {
	InventoryItemID uint64
	Quantity        uint64
}

type ReservationService struct {
	db *gorm.DB
}

func NewReservationService(db *gorm.DB) *ReservationService {
	return &ReservationService{db: db}
}

func (s *ReservationService) ReserveStock(
	ctx context.Context,
	orderID uint64,
	items []ReservationItemInput,
	expiresAt *time.Time,
) (*models.StockReservation, error) {

	if orderID == 0 || len(items) == 0 {
		return nil, ErrInvalidInput
	}

	// Merge duplicate inventory items.
	quantities := make(map[uint64]uint64)

	for _, item := range items {
		if item.InventoryItemID == 0 || item.Quantity == 0 {
			return nil, ErrInvalidQuantity
		}

		if ^uint64(0)-quantities[item.InventoryItemID] < item.Quantity {
			return nil, ErrInvalidQuantity
		}

		quantities[item.InventoryItemID] += item.Quantity
	}

	itemIDs := make([]uint64, 0, len(quantities))

	for id := range quantities {
		itemIDs = append(itemIDs, id)
	}

	// Consistent lock order reduces deadlock risk.
	sort.Slice(itemIDs, func(i, j int) bool {
		return itemIDs[i] < itemIDs[j]
	})

	var reservation models.StockReservation

	err := s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {

		reservationRepo := repositories.NewStockReservationRepository(tx)
		balanceRepo := repositories.NewStockBalanceRepository(tx)
		reservationItemRepo := repositories.NewStockReservationItemRepository(tx)
		movementRepo := repositories.NewStockMovementRepository(tx)

		// Ensure one reservation per order.
		existing, err := reservationRepo.FindByOrderID(ctx, orderID)

		if err == nil {
			_ = existing
			return ErrInventoryItemExists
		}

		if err != gorm.ErrRecordNotFound {
			return err
		}

		reservation = models.StockReservation{
			OrderID:   orderID,
			Status:    models.ReservationStatusReserved,
			ExpiresAt: expiresAt,
		}

		if err := reservationRepo.Create(ctx, &reservation); err != nil {
			return err
		}

		reservationItems := make([]models.StockReservationItem, 0, len(itemIDs))

		for _, itemID := range itemIDs {

			balance, err := balanceRepo.LockByInventoryItemID(ctx, itemID)
			if err != nil {
				return err
			}

			available := balance.QuantityOnHand - balance.QuantityReserved
			quantity := quantities[itemID]

			if balance.QuantityReserved > balance.QuantityOnHand ||
				available < quantity {
				return ErrInsufficientStock
			}

			balance.QuantityReserved += quantity

			if err := balanceRepo.Update(ctx, balance); err != nil {
				return err
			}

			reservationItems = append(
				reservationItems,
				models.StockReservationItem{
					ReservationID:   reservation.ID,
					InventoryItemID: itemID,
					Quantity:        quantity,
				},
			)

			movement := models.StockMovement{
				InventoryItemID: itemID,
				MovementType:    models.MovementTypeReserved,
				Quantity:        quantity,
				ReferenceType:   stringPointer("reservation"),
				ReferenceID:     uint64Pointer(reservation.ID),
			}

			if err := movementRepo.Create(ctx, &movement); err != nil {
				return err
			}
		}

		return reservationItemRepo.CreateBatch(ctx, reservationItems)
	})

	if err != nil {
		return nil, err
	}

	return &reservation, nil
}

// ConfirmReservation finalizes a reservation and deducts physical stock.
func (s *ReservationService) ConfirmReservation(
	ctx context.Context,
	orderID uint64,
) error {
	return s.finalizeReservation(
		ctx,
		orderID,
		models.ReservationStatusConfirmed,
	)
}

// ReleaseReservation releases a reservation back to available stock.
func (s *ReservationService) ReleaseReservation(
	ctx context.Context,
	orderID uint64,
) error {
	return s.finalizeReservation(
		ctx,
		orderID,
		models.ReservationStatusReleased,
	)
}

// ExpireReservation releases stock and marks the reservation as expired.
func (s *ReservationService) ExpireReservation(
	ctx context.Context,
	orderID uint64,
) error {
	return s.finalizeReservation(
		ctx,
		orderID,
		models.ReservationStatusExpired,
	)
}

func (s *ReservationService) finalizeReservation(
	ctx context.Context,
	orderID uint64,
	targetStatus models.ReservationStatus,
) error {

	return s.db.WithContext(ctx).Transaction(func(tx *gorm.DB) error {

		reservationRepo := repositories.NewStockReservationRepository(tx)
		balanceRepo := repositories.NewStockBalanceRepository(tx)
		movementRepo := repositories.NewStockMovementRepository(tx)

		reservation, err := reservationRepo.LockByOrderID(ctx, orderID)
		if err != nil {
			if err == gorm.ErrRecordNotFound {
				return ErrReservationNotFound
			}

			return err
		}

		if reservation.Status != models.ReservationStatusReserved {
			return ErrInvalidReservation
		}

		if targetStatus == models.ReservationStatusExpired &&
			(reservation.ExpiresAt == nil ||
				reservation.ExpiresAt.After(time.Now())) {
			return ErrInvalidReservation
		}

		if targetStatus == models.ReservationStatusConfirmed &&
			reservation.ExpiresAt != nil &&
			!reservation.ExpiresAt.After(time.Now()) {
			return ErrInvalidReservation
		}

		if len(reservation.Items) == 0 {
			return ErrInvalidReservation
		}

		// Lock balances in a consistent order.
		items := reservation.Items

		sort.Slice(items, func(i, j int) bool {
			return items[i].InventoryItemID < items[j].InventoryItemID
		})

		for _, item := range items {

			balance, err := balanceRepo.LockByInventoryItemID(
				ctx,
				item.InventoryItemID,
			)
			if err != nil {
				return err
			}

			if balance.QuantityReserved < item.Quantity ||
				balance.QuantityOnHand < item.Quantity {
				return ErrInvalidInput
			}

			balance.QuantityReserved -= item.Quantity

			movementType := models.MovementTypeReleased

			if targetStatus == models.ReservationStatusConfirmed {
				balance.QuantityOnHand -= item.Quantity
				movementType = models.MovementTypeStockOut
			}

			if err := balanceRepo.Update(ctx, balance); err != nil {
				return err
			}

			movement := models.StockMovement{
				InventoryItemID: item.InventoryItemID,
				MovementType:    movementType,
				Quantity:        item.Quantity,
				ReferenceType:   stringPointer("reservation"),
				ReferenceID:     uint64Pointer(reservation.ID),
			}

			if err := movementRepo.Create(ctx, &movement); err != nil {
				return err
			}
		}

		now := time.Now()

		reservation.Status = targetStatus

		if targetStatus == models.ReservationStatusConfirmed {
			reservation.ConfirmedAt = &now
		} else {
			reservation.ReleasedAt = &now
		}

		return reservationRepo.Update(ctx, reservation)
	})
}

func stringPointer(value string) *string {
	return &value
}

func uint64Pointer(value uint64) *uint64 {
	return &value
}

// GetReservationByOrderID returns a reservation with its items.
func (s *ReservationService) GetReservationByOrderID(
	ctx context.Context,
	orderID uint64,
) (*models.StockReservation, error) {

	if orderID == 0 {
		return nil, ErrInvalidInput
	}

	reservationRepo := repositories.NewStockReservationRepository(s.db)

	reservation, err := reservationRepo.FindByOrderID(ctx, orderID)
	if err != nil {
		return nil, err
	}

	return reservation, nil
}
